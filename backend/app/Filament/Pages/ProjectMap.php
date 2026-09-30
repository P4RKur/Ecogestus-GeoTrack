<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Records\RecordResource;
use App\Filament\Resources\Records\Tables\RecordsTable;
use App\Models\Project;
use App\Models\Record;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Mapa por projeto (ponto 20): por omissão, só os registos do projeto selecionado. */
class ProjectMap extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Trabalho de campo';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Mapa';

    protected static ?string $title = 'Mapa';

    protected static ?string $slug = 'mapa';

    protected string $view = 'filament.pages.project-map';

    /** Limite de pontos num só mapa (acima disto: filtrar por técnico/data, ou API por área — Fase 2). */
    public const MAX_POINTS = 5000;

    #[Url(as: 'project')]
    public ?string $project = null;

    #[Url(as: 'tecnico')]
    public ?string $technician = null;

    public function mount(): void
    {
        $this->project ??= Project::query()->notArchived()->where('status', 'active')->orderBy('name')->value('uuid')
            ?? Project::query()->orderByDesc('created_at')->value('uuid');
    }

    public function updated(): void
    {
        $this->dispatch('map-data', points: $this->points());
    }

    public function getProjectOptions(): array
    {
        return Project::query()->orderByRaw('archived_at is not null')->orderBy('name')->pluck('name', 'uuid')->all();
    }

    public function getTechnicianOptions(): array
    {
        $project = $this->currentProject();

        return $project ? $project->records()->join('users', 'users.id', '=', 'records.user_id')
            ->distinct()->orderBy('users.name')->pluck('users.name', 'users.uuid')->all() : [];
    }

    public function currentProject(): ?Project
    {
        return $this->project ? Project::where('uuid', $this->project)->first() : null;
    }

    /** @return list<array<string, mixed>> */
    public function points(): array
    {
        $project = $this->currentProject();
        if (! $project) {
            return [];
        }

        return $project->records()
            ->whereNotNull('latitude')
            ->with('user:id,uuid,name')
            ->when($this->technician, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('uuid', $this->technician)))
            ->latest('client_created_at')
            ->limit(self::MAX_POINTS)
            ->get()
            ->map(fn (Record $r) => [
                'lat' => $r->latitude,
                'lng' => $r->longitude,
                'code' => $r->code,
                'title' => RecordsTable::title($r),
                'user' => $r->user->name,
                'date' => $r->client_created_at?->format('d/m/Y H:i'),
                'conflict' => $r->has_conflict,
                'url' => RecordResource::getUrl('view', ['record' => $r]),
            ])->all();
    }
}
