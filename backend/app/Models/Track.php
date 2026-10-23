<?php

namespace App\Models;

use App\Services\Tracks\TrackAnalyzer;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Percurso realizado por um técnico num projeto (docs/PERCURSOS.md). */
class Track extends Model
{
    use HasUuids;

    protected $fillable = [
        'uuid', 'project_id', 'user_id', 'device_id', 'started_at', 'ended_at', 'form_version_id', 'form_data',
        'distance_m', 'duration_s', 'moving_s', 'stopped_s', 'stops', 'avg_speed_kmh', 'avg_moving_speed_kmh',
        'pauses', 'pause_s', 'unloads', 'unload_s', 'unload_distance_m',
        'points_count', 'min_lat', 'min_lng', 'max_lat', 'max_lng',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'form_data' => 'array',
            'distance_m' => 'float',
            'unload_distance_m' => 'float',
            'avg_speed_kmh' => 'float',
            'avg_moving_speed_kmh' => 'float',
            'min_lat' => 'float',
            'min_lng' => 'float',
            'max_lat' => 'float',
            'max_lng' => 'float',
        ];
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formVersion(): BelongsTo
    {
        return $this->belongsTo(ProjectFormVersion::class, 'form_version_id');
    }

    /** Pausas e descargas, por ordem. */
    public function events(): HasMany
    {
        return $this->hasMany(TrackEvent::class)->orderBy('started_at');
    }

    public function points(): HasMany
    {
        return $this->hasMany(TrackPoint::class)->orderBy('recorded_at');
    }

    public function segments(): HasMany
    {
        return $this->hasMany(TrackSegment::class)->orderBy('position');
    }

    public function stopSegments(): HasMany
    {
        return $this->segments()->where('state', 'stopped');
    }

    /**
     * Troços em movimento como listas de [lat, lng] (pontos com precisão aceitável), para desenhar as
     * setas de direção só onde o técnico se deslocava. `$maxPoints` simplifica cada troço para o ecrã.
     *
     * @return list<list<array{0: float, 1: float}>>
     */
    public function movingRuns(?int $maxPoints = null): array
    {
        $moving = $this->loadMissing('segments')->segments->where('state', 'moving');
        if ($moving->isEmpty()) {
            return [];
        }

        $points = $this->points()
            ->where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', TrackAnalyzer::MAX_ACCURACY_M))
            ->get(['recorded_at', 'latitude', 'longitude']);

        return $moving->map(function (TrackSegment $s) use ($points, $maxPoints) {
            $run = $points->filter(fn ($p) => $p->recorded_at->between($s->started_at, $s->ended_at))->values();
            if ($maxPoints && $run->count() > $maxPoints) {
                $step = (int) ceil($run->count() / $maxPoints);
                $run = $run->filter(fn ($p, $i) => $i % $step === 0 || $i === $run->count() - 1)->values();
            }

            return $run->map(fn ($p) => [$p->latitude, $p->longitude])->all();
        })->filter(fn ($run) => count($run) > 1)->values()->all();
    }

    /**
     * Linhas para o mapa: o circuito (sem os pontos das descargas, partido nas pausas e descargas) e o
     * trajeto de cada descarga à parte; e onde houve pausas. Só pontos com precisão aceitável.
     * `$maxPoints` simplifica cada linha para o ecrã.
     *
     * @return array{circuit: list<list<array{0: float, 1: float}>>, unloads: list<array{line: list<array{0: float, 1: float}>, label: string}>, pauses: list<array{lat: ?float, lng: ?float, label: string}>}
     */
    public function routeParts(?int $maxPoints = null): array
    {
        $tz = config('geotrack.display_timezone');
        $events = $this->relationLoaded('events') ? $this->events : $this->events()->get();
        $points = $this->points()
            ->where(fn ($q) => $q->whereNull('accuracy')->orWhere('accuracy', '<=', TrackAnalyzer::MAX_ACCURACY_M))
            ->get(['recorded_at', 'latitude', 'longitude']);

        $simplify = function (array $line) use ($maxPoints) {
            if (! $maxPoints || count($line) <= $maxPoints) {
                return $line;
            }
            $step = (int) ceil(count($line) / $maxPoints);

            return array_values(array_filter($line, fn ($p, $i) => $i % $step === 0 || $i === count($line) - 1, ARRAY_FILTER_USE_BOTH));
        };
        $when = fn ($e) => $e->started_at->timezone($tz)->format('H:i').'–'.$e->ended_at->timezone($tz)->format('H:i')
            .' · '.self::formatDuration($e->ended_at->getTimestamp() - $e->started_at->getTimestamp());

        $circuit = [];
        $piece = [];
        $unloads = [];
        $i = 0;
        $n = $points->count();
        foreach ($events as $e) {
            // circuito até ao início do evento; depois, os pontos dentro dele
            for (; $i < $n && $points[$i]->recorded_at < $e->started_at; $i++) {
                $piece[] = [$points[$i]->latitude, $points[$i]->longitude];
            }
            if (count($piece) > 1) {
                $circuit[] = $simplify($piece);
            }
            $piece = [];
            $inside = [];
            for (; $i < $n && $points[$i]->recorded_at <= $e->ended_at; $i++) {
                $inside[] = [$points[$i]->latitude, $points[$i]->longitude];
            }
            if ($e->type === TrackEvent::UNLOAD && count($inside) > 1) {
                $distance = $this->segments->firstWhere(fn ($s) => $s->state === 'unload' && $s->started_at->eq($e->started_at))?->distance_m;
                $unloads[] = ['line' => $simplify($inside), 'label' => 'Descarga '.$when($e).($distance !== null ? ' · '.self::formatDistance($distance) : '')];
            }
        }
        for (; $i < $n; $i++) {
            $piece[] = [$points[$i]->latitude, $points[$i]->longitude];
        }
        if (count($piece) > 1) {
            $circuit[] = $simplify($piece);
        }

        $pauses = $events->where('type', TrackEvent::PAUSE)->map(fn ($e) => [
            'lat' => $e->latitude, 'lng' => $e->longitude, 'label' => 'Pausa '.$when($e),
        ])->filter(fn ($p) => $p['lat'] !== null)->values()->all();

        return ['circuit' => $circuit, 'unloads' => $unloads, 'pauses' => $pauses];
    }

    /** "1 h 25 min", "12 min", "4 min 50 s", "40 s" */
    public static function formatDuration(int $seconds): string
    {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        $s = $seconds % 60;

        return match (true) {
            $h > 0 => "{$h} h ".str_pad((string) $m, 2, '0', STR_PAD_LEFT).' min',
            $m >= 10 => "{$m} min",
            $m > 0 => $s > 0 ? "{$m} min {$s} s" : "{$m} min", // abaixo de 10 min os segundos contam
            default => "{$seconds} s",
        };
    }

    public static function formatDistance(float $meters): string
    {
        return $meters >= 1000
            ? number_format($meters / 1000, 2, ',', '.').' km'
            : number_format($meters, 0, ',', '.').' m';
    }
}
