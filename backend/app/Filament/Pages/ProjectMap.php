<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Records\RecordResource;
use App\Filament\Resources\Records\Tables\RecordsTable;
use App\Filament\Resources\Tracks\TrackResource;
use App\Models\Project;
use App\Models\Record;
use App\Models\Track;
use App\Models\User;
use App\Services\Export\MapExporter;
use App\Services\Tracks\TrackAnalyzer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/** Mapa por projeto (ponto 20): por omissão, só os registos do projeto selecionado. */
class ProjectMap extends Page
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Dados de campo';

    protected static ?string $intro = 'Registos e percursos de cada projeto no mapa.';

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

    #[Url(as: 'percursos')]
    public bool $showTracks = false;

    /** Intervalo de dias (AAAA-MM-DD): registos criados e percursos que se cruzam com ele. */
    #[Url(as: 'de')]
    public string $from = '';

    #[Url(as: 'ate')]
    public string $to = '';

    /** Máximo de percursos desenhados e de pontos por linha no ecrã (a exportação leva todos os pontos). */
    public const MAX_TRACKS = 200;

    public const MAX_TRACK_POINTS = 400;

    /** Capa dos cartões: quadrícula de ~1 km (graus) onde se procura a zona com mais registos. */
    public const CELL_DEG = 0.01;

    /** Máximo de pontos desenhados na capa de cada cartão. */
    public const COVER_POINTS = 300;

    /** Sem projeto escolhido mostram-se os cartões dos projetos; ao escolher um, o mapa desse projeto. */
    public function openProject(string $uuid): void
    {
        $this->reset('technician', 'from', 'to', 'showTracks');
        $this->project = $uuid;
    }

    /** Volta aos cartões dos projetos. */
    public function backToProjects(): void
    {
        $this->reset('project', 'technician', 'from', 'to', 'showTracks');
    }

    /**
     * Cartões: todos os projetos menos os rascunhos (ativos primeiro, arquivados no fim), como na Galeria.
     * A capa é um mapa da zona com mais registos (a quadrícula de ~1 km mais cheia e as vizinhas);
     * sem registos com localização, a capa é a marca da plataforma.
     *
     * @return list<array{uuid: string, name: string, status: string, color: string, records: int, last: ?string, cover: ?array{points: list<array{0: float, 1: float}>}}>
     */
    public function projectCards(): array
    {
        $projects = Project::query()
            ->where('status', '!=', \App\Enums\ProjectStatus::Draft->value)
            ->orderByRaw('archived_at is not null')
            ->orderByRaw("case status when 'active' then 0 when 'paused' then 1 else 2 end")
            ->orderBy('name')
            ->get();

        $located = fn () => Record::query()
            ->whereIn('project_id', $projects->modelKeys())
            ->whereNotNull('latitude')->whereNotNull('longitude');

        $totals = $located()
            ->groupBy('project_id')
            ->selectRaw('project_id, count(*) as records, max(client_created_at) as last')
            ->toBase()->get()->keyBy('project_id');

        // a quadrícula mais cheia de cada projeto (empate: a de registos mais recentes)
        $cell = self::CELL_DEG;
        $densest = $located()
            ->selectRaw("project_id, floor(latitude / {$cell}) as gx, floor(longitude / {$cell}) as gy, count(*) as n, max(client_created_at) as last")
            ->groupByRaw("project_id, floor(latitude / {$cell}), floor(longitude / {$cell})")
            ->toBase()->get()
            ->sortByDesc(fn ($c) => [$c->n, $c->last])
            ->unique('project_id')
            ->keyBy('project_id');

        $tz = config('geotrack.display_timezone');

        return $projects->map(function (Project $p) use ($totals, $densest, $located, $cell, $tz) {
            $total = $totals->get($p->id);
            $zone = $densest->get($p->id);

            $cover = $zone ? ['points' => $located()
                ->where('project_id', $p->id)
                ->whereBetween('latitude', [($zone->gx - 1) * $cell, ($zone->gx + 2) * $cell])
                ->whereBetween('longitude', [($zone->gy - 1) * $cell, ($zone->gy + 2) * $cell])
                ->latest('client_created_at')
                ->limit(self::COVER_POINTS)
                ->get(['latitude', 'longitude'])
                ->map(fn (Record $r) => [round($r->latitude, 6), round($r->longitude, 6)])
                ->all()] : null;

            return [
                'uuid' => $p->uuid,
                'name' => $p->name,
                'status' => $p->isArchived() ? 'Arquivado' : $p->status->label(),
                'color' => $p->isArchived() ? 'gray' : $p->status->color(),
                'records' => (int) ($total->records ?? 0),
                'last' => $total?->last ? \Illuminate\Support\Carbon::parse($total->last)->timezone($tz)->format('d/m/Y') : null,
                'cover' => $cover,
            ];
        })->values()->all();
    }

    public function updated(): void
    {
        $this->dispatch('map-data', points: $this->points(), tracks: $this->tracks());
    }

    public function clearDates(): void
    {
        $this->from = $this->to = '';
        $this->updated();
    }

    /** @return array{0: ?\Illuminate\Support\Carbon, 1: ?\Illuminate\Support\Carbon} */
    private function period(): array
    {
        return MapExporter::period($this->from, $this->to);
    }

    public function periodLabel(): ?string
    {
        [$start, $end] = $this->period();
        $tz = config('geotrack.display_timezone');
        $fmt = fn ($d) => $d->copy()->timezone($tz)->format('d/m/Y');

        return match (true) {
            $start && $end && $fmt($start) === $fmt($end) => 'em '.$fmt($start),
            $start && $end => 'de '.$fmt($start).' a '.$fmt($end),
            (bool) $start => 'desde '.$fmt($start),
            (bool) $end => 'até '.$fmt($end),
            default => null,
        };
    }

    /** "Exportar mapa" (GPX/KML/KMZ/GeoJSON): exatamente o que o mapa mostra — projeto e técnico escolhidos. */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportMap')
                ->label('Exportar mapa')
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn () => $this->currentProject() !== null)
                ->modalHeading(fn () => 'Exportar mapa — '.($this->currentProject()?->name ?? ''))
                ->modalDescription(fn () => ($this->technician
                    ? 'Só os pontos e percursos do técnico selecionado'
                    : 'Todos os pontos com localização do projeto')
                    .($this->periodLabel() ? ', '.$this->periodLabel() : '').'.')
                ->modalSubmitActionLabel('Descarregar')
                ->fillForm(fn () => ['format' => 'kmz', 'tracks' => $this->showTracks, 'stops' => true])
                ->schema([
                    Radio::make('format')
                        ->label('Formato')
                        ->options(MapExporter::FORMATS)
                        ->descriptions([
                            'gpx' => 'GPS e apps de navegação (Garmin, OsmAnd), QGIS.',
                            'kml' => 'Google Earth, Google My Maps, QGIS.',
                            'kmz' => 'KML comprimido: o mais prático para Google Earth e para enviar por email.',
                            'geojson' => 'QGIS, ArcGIS e aplicações web.',
                        ])
                        ->required(),
                    Toggle::make('tracks')->label('Incluir percursos (linhas)')->live(),
                    Toggle::make('stops')->label('Incluir as paragens dos percursos')
                        ->visible(fn (Get $get) => (bool) $get('tracks')),
                ])
                ->action(function (array $data) {
                    $file = app(MapExporter::class)->export(
                        $this->currentProject(),
                        $data['format'],
                        $this->technician ? User::where('uuid', $this->technician)->first() : null,
                        includeTracks: (bool) ($data['tracks'] ?? false),
                        includeStops: (bool) ($data['stops'] ?? false),
                        by: auth()->user(),
                        from: $this->from ?: null,
                        to: $this->to ?: null,
                    );

                    Notification::make()->success()
                        ->title("{$file['records']} registos e {$file['tracks']} percursos exportados.")
                        ->send();

                    return response()->download($file['path'], $file['name'])->deleteFileAfterSend();
                }),
        ];
    }

    public function getTechnicianOptions(): array
    {
        $project = $this->currentProject();

        if (! $project) {
            return [];
        }

        // Quem tem registos ou percursos neste projeto.
        return User::query()
            ->where(fn ($q) => $q
                ->whereIn('id', $project->records()->select('user_id'))
                ->orWhereIn('id', $project->tracks()->select('user_id')))
            ->orderBy('name')
            ->pluck('name', 'uuid')
            ->all();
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

        [$start, $end] = $this->period();

        return $project->records()
            ->whereNotNull('latitude')
            ->with('user:id,uuid,name')
            ->when($this->technician, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('uuid', $this->technician)))
            ->when($start, fn ($q) => $q->where('client_created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('client_created_at', '<=', $end))
            ->latest('client_created_at')
            ->limit(self::MAX_POINTS)
            ->get()
            ->map(fn (Record $r) => [
                'lat' => $r->latitude,
                'lng' => $r->longitude,
                'code' => $r->code,
                'title' => RecordsTable::title($r),
                'user' => $r->user->name,
                'date' => $r->client_created_at?->timezone(config('geotrack.display_timezone'))->format('d/m/Y H:i'),
                'conflict' => $r->has_conflict,
                'url' => RecordResource::getUrl('view', ['record' => $r]),
            ])->all();
    }

    /** Percursos para desenhar (linhas simplificadas para o ecrã). @return list<array<string, mixed>> */
    public function tracks(): array
    {
        $project = $this->currentProject();
        if (! $project || ! $this->showTracks) {
            return [];
        }

        $tz = config('geotrack.display_timezone');
        [$start, $end] = $this->period();

        return $project->tracks()
            ->with(['user:id,uuid,name', 'stopSegments', 'segments', 'events'])
            ->when($this->technician, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('uuid', $this->technician)))
            ->when($start, fn ($q) => $q->where('ended_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('started_at', '<=', $end))
            ->latest('started_at')
            ->limit(self::MAX_TRACKS)
            ->get()
            ->map(function (Track $t) use ($tz) {
                $points = $t->points()
                    ->where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', TrackAnalyzer::MAX_ACCURACY_M))
                    ->get(['latitude', 'longitude']);
                $step = max(1, (int) ceil($points->count() / self::MAX_TRACK_POINTS));
                $line = $points->filter(fn ($p, $i) => $i % $step === 0 || $i === $points->count() - 1)
                    ->map(fn ($p) => [$p->latitude, $p->longitude])->values()->all();
                // com pausas/descargas: circuito por troços, descargas e pausas à parte
                $parts = $t->events->isNotEmpty() ? $t->routeParts(self::MAX_TRACK_POINTS) : null;

                return [
                    'line' => $line,
                    'circuit' => $parts['circuit'] ?? [$line],
                    'unloads' => $parts['unloads'] ?? [],
                    'pauses' => $parts['pauses'] ?? [],
                    'label' => $t->user->name.' · '.$t->started_at->timezone($tz)->format('d/m/Y H:i')
                        .' · '.Track::formatDistance($t->distance_m).' · '.Track::formatDuration($t->duration_s),
                    'url' => TrackResource::getUrl('view', ['record' => $t]),
                    'start' => $t->user->name.' · '.$t->started_at->timezone($tz)->format('d/m H:i'),
                    'end' => $t->user->name.' · '.$t->ended_at->timezone($tz)->format('d/m H:i'),
                    'runs' => $t->movingRuns(self::MAX_TRACK_POINTS),
                    'stops' => $t->stopSegments->map(fn ($s) => [
                        'lat' => $s->latitude,
                        'lng' => $s->longitude,
                        'label' => 'Paragem '.$s->started_at->timezone($tz)->format('H:i').'–'.$s->ended_at->timezone($tz)->format('H:i')
                            .' · '.Track::formatDuration($s->duration_s),
                    ])->all(),
                ];
            })
            ->all();
    }
}
