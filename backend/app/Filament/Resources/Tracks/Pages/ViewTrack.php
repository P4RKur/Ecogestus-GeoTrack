<?php

namespace App\Filament\Resources\Tracks\Pages;

use App\Filament\Resources\Tracks\TrackResource;
use App\Models\Track;
use App\Services\Export\MapExporter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ViewRecord;

class ViewTrack extends ViewRecord
{
    protected static string $resource = TrackResource::class;

    public function getTitle(): string
    {
        /** @var Track $t */
        $t = $this->record;

        return 'Percurso de '.$t->user->name.' · '.$t->started_at->copy()->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i');
    }

    /** Descarregar este percurso (linha + paragens) em GPX, KML, KMZ ou GeoJSON. */
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(collect(MapExporter::FORMATS)->map(fn (string $label, string $format) => Action::make('export_'.$format)
                ->label($label)
                ->action(function () use ($format) {
                    $file = app(MapExporter::class)->exportTrack($this->record, $format, auth()->user());

                    return response()->download($file['path'], $file['name'])->deleteFileAfterSend();
                }))->values()->all())
                ->label('Exportar')
                ->icon('heroicon-o-arrow-down-tray')
                ->button(),
        ];
    }
}
