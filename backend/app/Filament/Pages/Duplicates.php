<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Records\RecordResource;
use App\Models\DuplicateDismissal;
use App\Models\Project;
use App\Models\Record;
use App\Providers\AppServiceProvider;
use App\Services\Audit\AuditLogger;
use App\Services\Records\DuplicateFinder;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use UnitEnum;

/**
 * Possíveis duplicados: registos do mesmo projeto a menos da distância definida no projeto.
 * O administrador abre os dois, apaga o que estiver a mais (na página do registo, como sempre) ou marca
 * o par como "não é duplicado". Nada é apagado nem juntado automaticamente.
 */
class Duplicates extends Page
{
    use \App\Filament\Support\PageIntro;
    use WithPagination;

    protected static string $eyebrow = 'Dados de campo';

    protected static ?string $intro = 'Registos do mesmo projeto muito próximos um do outro: confirme se são o mesmo ponto.';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare2Stack;

    protected static string|UnitEnum|null $navigationGroup = 'Trabalho de campo';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Possíveis duplicados';

    protected static ?string $title = 'Possíveis duplicados';

    protected static ?string $slug = 'duplicados';

    protected string $view = 'filament.pages.duplicates';

    #[Url(as: 'projeto')]
    public string $project = '';

    #[Url(as: 'por_pagina')]
    public int $perPage = 20;

    public function updated(string $property): void
    {
        if (in_array($property, ['project', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    /** Projetos com o aviso ligado, para o filtro. */
    public function projectOptions(): array
    {
        return Project::query()->orderBy('name')->get()
            ->filter(fn (Project $p) => $p->duplicateRadius() > 0)
            ->mapWithKeys(fn (Project $p) => [$p->uuid => $p->name.' ('.$p->duplicateRadius().' m)'])
            ->all();
    }

    public function pairs(): LengthAwarePaginator
    {
        $projectId = $this->project === '' ? null : Project::where('uuid', $this->project)->value('id');
        $all = app(DuplicateFinder::class)->pairs($projectId);

        $perPage = in_array($this->perPage, AppServiceProvider::PER_PAGE, true) ? $this->perPage : 20;
        $page = max(1, $this->getPage());
        $slice = $all->forPage($page, $perPage)->values();

        $records = Record::query()
            ->whereIn('id', $slice->pluck('a_id')->merge($slice->pluck('b_id')))
            ->with(['user:id,name', 'project:id,name', 'photos' => fn ($q) => $q->whereNotNull('uploaded_at')->orderBy('number')])
            ->get()->keyBy('id');

        $tz = config('geotrack.display_timezone');
        $card = function (?Record $r) use ($tz) {
            $photo = $r?->photos->first();

            return [
                'id' => $r?->id,
                'code' => $r?->code ?? '—',
                'technician' => $r?->user?->name ?? '—',
                'date' => $r?->client_created_at?->timezone($tz)->format('d/m/Y H:i'),
                'status' => $r?->status,
                'thumb' => $photo?->stableUrl(thumb: true),
                'url' => $r ? RecordResource::getUrl('view', ['record' => $r]) : null,
            ];
        };

        $rows = $slice->map(function ($pair) use ($records, $card) {
            $a = $records->get($pair->a_id);
            $b = $records->get($pair->b_id);

            return [
                'a' => $card($a),
                'b' => $card($b),
                'project' => $a?->project?->name ?? '—',
                'distance' => number_format($pair->distance, $pair->distance < 10 ? 1 : 0, ',', '.'),
                'same_answers' => $a && $b && $a->form_data == $b->form_data,
                'same_technician' => $a && $b && $a->user_id === $b->user_id,
            ];
        });

        return new LengthAwarePaginator($rows, $all->count(), $perPage, $page);
    }

    /** "Não é duplicado": o par deixa de aparecer (fica na auditoria). */
    public function dismiss(int $a, int $b): void
    {
        [$a, $b] = [min($a, $b), max($a, $b)];
        $recordA = Record::find($a);
        $recordB = Record::find($b);
        if (! $recordA || ! $recordB || $recordA->project_id !== $recordB->project_id) {
            return;
        }

        DuplicateDismissal::firstOrCreate(['record_a_id' => $a, 'record_b_id' => $b], ['user_id' => auth()->id()]);
        AuditLogger::log('record.duplicate_dismissed', $recordA, changes: ['other_record' => $recordB->code ?? $b]);

        Notification::make()->success()->title('Marcado como não duplicado')
            ->body(($recordA->code ?? '—').' e '.($recordB->code ?? '—').' deixam de aparecer nesta lista.')->send();
    }
}
