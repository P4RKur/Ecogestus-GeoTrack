<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Percurso realizado por um técnico num projeto (docs/PERCURSOS.md). */
class Track extends Model
{
    use HasUuids;

    protected $fillable = [
        'uuid', 'project_id', 'user_id', 'device_id', 'started_at', 'ended_at',
        'distance_m', 'duration_s', 'moving_s', 'stopped_s', 'stops', 'avg_speed_kmh', 'avg_moving_speed_kmh',
        'points_count', 'min_lat', 'min_lng', 'max_lat', 'max_lng',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'distance_m' => 'float',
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
