<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trecho "em movimento" ou "parado" de um percurso, com início e fim. */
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

    public function isStop(): bool
    {
        return $this->state === 'stopped';
    }
}
