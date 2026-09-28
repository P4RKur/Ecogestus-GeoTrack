<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Record extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $attributes = [
        'form_data' => '{}',
        'status' => 'complete',
        'version' => 1,
        'has_conflict' => false,
        'location_source' => 'gps',
    ];

    protected $fillable = [
        'uuid', 'project_id', 'user_id', 'code', 'form_version_id',
        'latitude', 'longitude', 'gps_accuracy', 'altitude', 'location_timestamp', 'location_source',
        'form_data', 'status', 'version', 'has_conflict', 'device_id',
        'client_created_at', 'client_updated_at', 'synced_at',
    ];

    // geom é gerada pelo PostGIS e sync_seq pelo trigger; nunca escritas pela aplicação.
    protected $hidden = ['geom'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'gps_accuracy' => 'float',
            'altitude' => 'float',
            'location_timestamp' => 'datetime',
            'form_data' => 'array',
            'has_conflict' => 'boolean',
            'client_created_at' => 'datetime',
            'client_updated_at' => 'datetime',
            'synced_at' => 'datetime',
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

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderBy('position');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(RecordRevision::class)->latest('id');
    }

    public function pendingConflicts(): HasMany
    {
        return $this->hasMany(RecordRevision::class)
            ->where('kind', RecordRevision::KIND_CONFLICT)
            ->whereNull('resolved_at');
    }

    public function locationSnapshot(): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'gps_accuracy' => $this->gps_accuracy,
            'altitude' => $this->altitude,
            'location_timestamp' => $this->location_timestamp?->toIso8601String(),
            'location_source' => $this->location_source,
        ];
    }
}
