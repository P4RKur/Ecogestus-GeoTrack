<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trecho de um percurso, com início e fim: "em movimento" ou "parado" (calculados a partir do GPS),
 * ou "pausa" / "descarga" (marcados pelo técnico com os botões da app).
 */
class TrackSegment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'track_id', 'position', 'state', 'started_at', 'ended_at', 'duration_s', 'distance_m', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'distance_m' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public const STATES = [
        'moving' => ['label' => 'Em movimento', 'symbol' => '▶', 'color' => '#1E8E3E'],
        'stopped' => ['label' => 'Parado', 'symbol' => '■', 'color' => '#C8741E'],
        'pause' => ['label' => 'Pausa', 'symbol' => 'II', 'color' => '#2563EB'],
        'unload' => ['label' => 'Descarga', 'symbol' => '⇄', 'color' => '#7C3AED'],
    ];

    public function isStop(): bool
    {
        return $this->state === 'stopped';
    }

    public function label(): string
    {
        return self::STATES[$this->state]['label'] ?? $this->state;
    }

    public function symbol(): string
    {
        return self::STATES[$this->state]['symbol'] ?? '•';
    }

    public function color(): string
    {
        return self::STATES[$this->state]['color'] ?? '#666666';
    }

    /** Tem distância própria (em movimento, ou o trajeto de uma descarga)? */
    public function hasDistance(): bool
    {
        return $this->state === 'moving' || $this->state === 'unload';
    }
}
