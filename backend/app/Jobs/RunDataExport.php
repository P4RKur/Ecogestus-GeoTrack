<?php

namespace App\Jobs;

use App\Models\DataExport;
use App\Models\Project;
use App\Services\Export\PhotosExporter;
use App\Services\Export\RecordsExporter;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Gera o ficheiro de uma exportação no worker (fase 5) e avisa quem a pediu no sino do painel.
 * Só lê dados: nunca altera registos.
 */
class RunDataExport implements ShouldQueue
{
    use Queueable;

    /** Uma tentativa: se falhar, o administrador vê o erro e pede outra. */
    public int $tries = 1;

    /** 1 h: o ZIP com as fotografias de todos os projetos descarrega-as uma a uma do armazenamento. */
    public int $timeout = 3600;

    public function __construct(public DataExport $export) {}

    public function handle(RecordsExporter $exporter, PhotosExporter $photos): void
    {
        $export = $this->export->fresh();
        if (! $export || $export->status !== DataExport::QUEUED) {
            return;
        }

        $export->update(['status' => DataExport::RUNNING]);

        if ($export->isPhotos()) {
            $projects = Project::whereIn('id', $export->params['project_ids'] ?? [])->orderBy('name')->get();
            if ($projects->isEmpty()) {
                throw new \RuntimeException('Os projetos escolhidos já não existem.');
            }
            $file = $photos->export($projects, (bool) ($export->params['all_projects'] ?? false));
        } else {
            $request = $export->toRequest();
            if ($request->projects->isEmpty()) {
                throw new \RuntimeException('Os projetos escolhidos já não existem.');
            }
            $file = $exporter->export($request, $export->user);
        }

        $path = 'exports/'.$export->id.'/'.$file['name'];
        $disk = Storage::disk('local');
        $disk->makeDirectory(dirname($path));
        // mover em vez de copiar: um ZIP de fotografias pode ter vários GB (cópia só se for outro disco)
        if (! @rename($file['path'], $disk->path($path))) {
            $stream = fopen($file['path'], 'rb');
            $disk->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            @unlink($file['path']);
        }

        $export->update([
            'status' => DataExport::READY,
            'file_name' => $file['name'],
            'path' => $path,
            'records' => $file['count'],
            'finished_at' => now(),
            'expires_at' => now()->addDays(DataExport::KEEP_DAYS),
        ]);

        if ($export->user) {
            Notification::make()
                ->success()
                ->icon('heroicon-o-arrow-down-tray')
                ->title('Exportação pronta')
                ->body($export->label.' · '.number_format($file['count'], 0, ',', '.').' '.$export->countUnit().' ('.strtoupper($export->format).'). '
                    .'Disponível durante '.DataExport::KEEP_DAYS.' dias.')
                ->actions([
                    Action::make('download')->label('Descarregar')->button()->url($export->downloadUrl()),
                ])
                ->sendToDatabase($export->user);
        }
    }

    public function failed(?Throwable $e): void
    {
        $export = $this->export->fresh();
        if (! $export) {
            return;
        }

        $export->update([
            'status' => DataExport::FAILED,
            'error' => $e ? mb_substr($e->getMessage(), 0, 500) : null,
            'finished_at' => now(),
        ]);

        report($e);

        if ($export->user) {
            Notification::make()
                ->danger()
                ->title('A exportação falhou')
                ->body($export->label.'. Tente de novo; se voltar a falhar, contacte o suporte.')
                ->actions([
                    Action::make('open')->label('Ver exportações')->url(route('filament.admin.pages.exportacoes')),
                ])
                ->sendToDatabase($export->user);
        }
    }
}
