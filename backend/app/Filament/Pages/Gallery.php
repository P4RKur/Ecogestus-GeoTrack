<?php

namespace App\Filament\Pages;

use App\Enums\ProjectStatus;
use App\Filament\Resources\Records\RecordResource;
use App\Jobs\RunDataExport;
use App\Models\DataExport;
use App\Models\Photo;
use App\Models\Project;
use App\Models\User;
use App\Providers\AppServiceProvider;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use UnitEnum;

/** Todas as fotografias guardadas, em miniaturas com o código do registo por baixo. */
class Gallery extends Page
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Dados de campo';

    protected static ?string $intro = 'Fotografias recolhidas no terreno, por projeto e por dia.';

    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Trabalho de campo';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Galeria';

    protected static ?string $title = 'Galeria';

    protected static ?string $slug = 'galeria';

    protected string $view = 'filament.pages.gallery';

    public const SORTS = [
        'recentes' => 'Mais recentes primeiro',
        'antigas' => 'Mais antigas primeiro',
        'codigo' => 'Código (crescente)',
        'codigo_desc' => 'Código (decrescente)',
    ];

    public const PER_PAGE = AppServiceProvider::PER_PAGE;

    /** Filtros que, ao mudar, voltam à primeira página. */
    private const FILTERS = ['project', 'technician', 'code', 'from', 'to', 'sort', 'perPage'];

    #[Url(as: 'projeto')]
    public string $project = '';

    #[Url(as: 'tecnico')]
    public string $technician = '';

    #[Url(as: 'codigo')]
    public string $code = '';

    #[Url(as: 'de')]
    public string $from = '';

    #[Url(as: 'ate')]
    public string $to = '';

    #[Url(as: 'ordem')]
    public string $sort = 'recentes';

    #[Url(as: 'por_pagina')]
    public int $perPage = 50;

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    /** Limpa os filtros do projeto aberto (continua no mesmo projeto). */
    public function clearFilters(): void
    {
        $this->reset(array_diff(self::FILTERS, ['project', 'perPage']));
        $this->resetPage();
    }

    public function openProject(string $uuid): void
    {
        $this->project = $uuid;
        $this->updated('project');
    }

    /** Volta aos cartões dos projetos. */
    public function backToProjects(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    public function hasFilters(): bool
    {
        return $this->technician !== '' || trim($this->code) !== '' || $this->from !== '' || $this->to !== '';
    }

    public function currentProject(): ?Project
    {
        return $this->project === '' ? null : Project::firstWhere('uuid', $this->project);
    }

    /**
     * Cartões da página inicial: todos os projetos menos os rascunhos (ativos primeiro, arquivados no fim).
     * A capa é a fotografia mais recente; sem fotografias, a capa é a marca da plataforma.
     *
     * @return list<array{uuid: string, name: string, status: string, color: string, photos: int, records: int, cover: ?string, last: ?string}>
     */
    public function projectCards(): array
    {
        $projects = Project::query()
            ->where('status', '!=', ProjectStatus::Draft->value)
            ->orderByRaw('archived_at is not null')
            ->orderByRaw("case status when 'active' then 0 when 'paused' then 1 else 2 end")
            ->orderBy('name')
            ->get();

        $date = 'coalesce(photos.captured_at, records.client_created_at)';
        $photos = fn () => Photo::query()
            ->join('records', 'records.id', '=', 'photos.record_id')
            ->whereNull('records.deleted_at')
            ->whereNotNull('photos.uploaded_at')
            ->whereIn('photos.project_id', $projects->modelKeys());

        $counts = $photos()
            ->groupBy('photos.project_id')
            ->selectRaw('photos.project_id, count(*) as photos, count(distinct photos.record_id) as records')
            ->toBase()->get()->keyBy('project_id');

        // A mais recente de cada projeto (DISTINCT ON do PostgreSQL).
        $covers = $photos()
            ->selectRaw("distinct on (photos.project_id) photos.*, {$date} as taken_at")
            ->orderBy('photos.project_id')
            ->orderByRaw("{$date} desc")
            ->orderByDesc('photos.id')
            ->get()->keyBy('project_id');

        $tz = config('geotrack.display_timezone');

        return $projects->map(function (Project $p) use ($counts, $covers, $tz) {
            $cover = $covers->get($p->id);

            return [
                'uuid' => $p->uuid,
                'name' => $p->name,
                'status' => $p->isArchived() ? 'Arquivado' : $p->status->label(),
                'color' => $p->isArchived() ? 'gray' : $p->status->color(),
                'photos' => (int) ($counts->get($p->id)->photos ?? 0),
                'records' => (int) ($counts->get($p->id)->records ?? 0),
                'cover' => $cover?->stableUrl(thumb: true),
                'last' => $cover?->taken_at ? Carbon::parse($cover->taken_at)->timezone($tz)->format('d/m/Y') : null,
            ];
        })->values()->all();
    }

    /**
     * ZIP com as fotografias do projeto aberto ou, na lista de projetos, de todos (só administradores).
     * Gerado na fila de exportações: aviso no sino e em Exportações quando estiver pronto.
     */
    protected function getHeaderActions(): array
    {
        $zip = fn (string $name, bool $all) => Action::make($name)
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->visible(fn () => auth()->user()?->isAdmin() && ($all ? $this->project === '' : $this->currentProject() !== null))
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-photo')
            ->modalSubmitActionLabel('Preparar ZIP')
            ->action(fn () => $this->queuePhotosZip($all));

        return [
            $zip('downloadProjectPhotos', all: false)
                ->label('Descarregar fotografias')
                ->modalHeading(fn () => 'Fotografias de '.$this->currentProject()?->name)
                ->modalDescription(fn () => $this->zipDescription($this->zipCount($this->currentProject()))),
            $zip('downloadAllPhotos', all: true)
                ->label('Descarregar todas as fotografias')
                ->modalHeading('Fotografias de todos os projetos')
                ->modalDescription(fn () => $this->zipDescription($this->zipCount(null))),
        ];
    }

    /** Fotografias que vão no ZIP (as mesmas da Galeria, sem filtros). */
    private function zipCount(?Project $project): int
    {
        return Photo::query()
            ->join('records', 'records.id', '=', 'photos.record_id')
            ->whereNull('records.deleted_at')
            ->whereNotNull('photos.uploaded_at')
            ->when($project, fn ($q) => $q->where('photos.project_id', $project->id))
            ->count();
    }

    private function zipDescription(int $photos): string
    {
        return number_format($photos, 0, ',', '.').' fotografias num ZIP, todas na mesma pasta com o nome do código '
            .'(ex: SV-2026-000040-1.jpg), e a folha fotografias.csv com o registo, o projeto, o técnico, a data e as '
            .'coordenadas de cada uma. Os filtros da Galeria não se aplicam. Avisamos no sino quando estiver pronto.';
    }

    private function queuePhotosZip(bool $all): void
    {
        $projects = $all ? Project::query()->orderBy('name')->get() : collect([$this->currentProject()])->filter();
        if ($projects->isEmpty()) {
            return;
        }

        $export = DataExport::create([
            'user_id' => auth()->id(),
            'format' => DataExport::PHOTOS,
            'label' => 'Fotografias · '.($all ? 'todos os projetos' : $projects->first()->name),
            'params' => ['project_ids' => $projects->pluck('id')->all(), 'all_projects' => $all],
        ]);

        RunDataExport::dispatch($export);

        Notification::make()->success()
            ->title('ZIP das fotografias adicionado à fila')
            ->body('Avisamos no sino quando estiver pronto. Pode continuar a trabalhar.')
            ->actions([Action::make('open')->label('Ver exportações')->url(route('filament.admin.pages.exportacoes'))])
            ->send();
    }

    /** Técnicos com fotografias (no projeto escolhido, se houver). */
    public function getTechnicianOptions(): array
    {
        return User::query()
            ->whereIn('id', $this->baseQuery(withTechnician: false)->select('records.user_id'))
            ->orderBy('name')
            ->pluck('name', 'uuid')
            ->all();
    }

    /** Fotografias da página atual, prontas para a vista. */
    public function photos(): LengthAwarePaginator
    {
        $perPage = in_array($this->perPage, self::PER_PAGE, true) ? $this->perPage : 50;
        $tz = config('geotrack.display_timezone');

        $page = $this->sorted($this->baseQuery())
            ->with(['record:id,uuid,code,user_id,client_created_at', 'record.user:id,name', 'project:id,name'])
            ->paginate($perPage);

        $page->through(fn (Photo $p) => [
            'id' => $p->uuid,
            'code' => $p->code($p->record->code ?? '—'),
            'download' => $p->stableUrl(download: true),
            'thumb' => $p->stableUrl(thumb: true),
            'full' => $p->stableUrl(),
            'technician' => $p->record->user->name ?? '',
            'project' => $p->project->name ?? '',
            'date' => ($p->captured_at ?? $p->record->client_created_at)?->timezone($tz)->format('d/m/Y H:i'),
            'url' => RecordResource::getUrl('view', ['record' => $p->record]),
        ]);

        return $page;
    }

    /** Quantas fotografias e de quantos registos, com os filtros atuais. */
    public function totals(): array
    {
        $query = $this->baseQuery();
        $query->getQuery()->columns = null;
        $row = $query->selectRaw('count(*) as photos, count(distinct photos.record_id) as records')->toBase()->first();

        return ['photos' => (int) $row->photos, 'records' => (int) $row->records];
    }

    /** Fotografias com ficheiro, de registos não apagados, com os filtros aplicados. */
    private function baseQuery(bool $withTechnician = true): Builder
    {
        $tz = config('geotrack.display_timezone');
        $date = 'coalesce(photos.captured_at, records.client_created_at)';

        return Photo::query()
            ->select('photos.*')
            ->join('records', 'records.id', '=', 'photos.record_id')
            ->whereNull('records.deleted_at')
            ->whereNotNull('photos.uploaded_at')
            ->when($this->project !== '', fn ($q) => $q->whereIn('photos.project_id', Project::where('uuid', $this->project)->select('id')))
            ->when($withTechnician && $this->technician !== '', fn ($q) => $q->whereIn('records.user_id', User::where('uuid', $this->technician)->select('id')))
            // código da foto (SV-2026-000040-1) ou só do registo
            ->when(trim($this->code) !== '', fn ($q) => $q->whereRaw(
                "(records.code || coalesce('-' || photos.number, '')) ilike ?",
                ['%'.addcslashes(trim($this->code), '%_\\').'%'],
            ))
            ->when($this->validDate($this->from), fn ($q, $d) => $q->whereRaw("{$date} >= ?", [Carbon::parse($d, $tz)->startOfDay()->utc()]))
            ->when($this->validDate($this->to), fn ($q, $d) => $q->whereRaw("{$date} <= ?", [Carbon::parse($d, $tz)->endOfDay()->utc()]));
    }

    private function sorted(Builder $q): Builder
    {
        $date = 'coalesce(photos.captured_at, records.client_created_at)';

        return match ($this->sort) {
            'antigas' => $q->orderByRaw("{$date} asc")->orderBy('records.code')->orderBy('photos.number')->orderBy('photos.position'),
            'codigo' => $q->orderBy('records.code')->orderBy('photos.number')->orderBy('photos.position'),
            'codigo_desc' => $q->orderByDesc('records.code')->orderBy('photos.number')->orderBy('photos.position'),
            default => $q->orderByRaw("{$date} desc")->orderByDesc('records.code')->orderBy('photos.number')->orderBy('photos.position'),
        };
    }

    private function validDate(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
