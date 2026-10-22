<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pausa ou descarga marcada pelo técnico com os botões da app (docs/PERCURSOS.md §Pausas e descargas).
 * Pausa: o GPS para; descarga: o trajeto continua a ser gravado, à parte do circuito.
 */
class TrackEvent extends Model
{
    public const PAUSE = 'pause';

    public const UNLOAD = 'unload';

    public const TYPES = [self::PAUSE, self::UNLOAD];

    public $timestamps = false;

    protected $fillable = [
        'track_id', 'type', 'started_at', 'ended_at', 'latitude', 'longitude', 'end_latitude', 'end_longitude',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'latitude' => 'float',
            'longitude' => 'float',
            'end_latitude' => 'float',
            'end_longitude' => 'float',
        ];
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function label(): string
    {
        return $this->type === self::PAUSE ? 'Pausa' : 'Descarga';
    }

    /** Formato do TrackAnalyzer::analyzeWithEvents(). */
    public function toAnalyzer(): array
    {
        return [
            'type' => $this->type,
            'start' => $this->started_at->getTimestamp(),
            'end' => $this->ended_at->getTimestamp(),
            'lat' => $this->latitude,
            'lng' => $this->longitude,
        ];
    }
}
