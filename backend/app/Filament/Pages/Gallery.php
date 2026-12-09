<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Records\RecordResource;
use App\Models\Photo;
use App\Models\Project;
use App\Models\User;
use BackedEnum;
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
        'codigo' => 'Código do registo (crescente)',
        'codigo_desc' => 'Código do registo (decrescente)',
    ];

    public const PER_PAGE = [24, 48, 96];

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
    public int $perPage = 48;

    public function updated(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(self::FILTERS);
        $this->resetPage();
    }

    public function hasFilters(): bool
    {
        return $this->project !== '' || $this->technician !== '' || trim($this->code) !== '' || $this->from !== '' || $this->to !== '';
    }

    public function getProjectOptions(): array
    {
        return Project::query()->orderByRaw('archived_at is not null')->orderBy('name')->pluck('name', 'uuid')->all();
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
        $perPage = in_array($this->perPage, self::PER_PAGE, true) ? $this->perPage : 48;
        $tz = config('geotrack.display_timezone');

        $page = $this->sorted($this->baseQuery())
            ->with(['record:id,uuid,code,user_id,client_created_at', 'record.user:id,name', 'project:id,name'])
            ->paginate($perPage);

        $page->through(fn (Photo $p) => [
            'id' => $p->uuid,
            'code' => $p->record->code ?? '—',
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
            ->when(trim($this->code) !== '', fn ($q) => $q->where('records.code', 'ilike', '%'.addcslashes(trim($this->code), '%_\\').'%'))
            ->when($this->validDate($this->from), fn ($q, $d) => $q->whereRaw("{$date} >= ?", [Carbon::parse($d, $tz)->startOfDay()->utc()]))
            ->when($this->validDate($this->to), fn ($q, $d) => $q->whereRaw("{$date} <= ?", [Carbon::parse($d, $tz)->endOfDay()->utc()]));
    }

    private function sorted(Builder $q): Builder
    {
        $date = 'coalesce(photos.captured_at, records.client_created_at)';

        return match ($this->sort) {
            'antigas' => $q->orderByRaw("{$date} asc")->orderBy('records.code')->orderBy('photos.position'),
            'codigo' => $q->orderBy('records.code')->orderBy('photos.position'),
            'codigo_desc' => $q->orderByDesc('records.code')->orderBy('photos.position'),
            default => $q->orderByRaw("{$date} desc")->orderByDesc('records.code')->orderBy('photos.position'),
        };
    }

    private function validDate(string $value): ?string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
