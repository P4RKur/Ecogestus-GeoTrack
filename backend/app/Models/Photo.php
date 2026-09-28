<?php

namespace App\Models;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    use HasUuids, SoftDeletes;

    protected $attributes = [
        'position' => 0,
        'is_primary' => false,
    ];

    protected $fillable = [
        'uuid', 'project_id', 'record_id', 'user_id', 'storage_key', 'thumb_key',
        'position', 'is_primary', 'field_key', 'latitude', 'longitude', 'captured_at',
        'file_size', 'mime_type', 'width', 'height', 'sha256', 'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'captured_at' => 'datetime',
            'uploaded_at' => 'datetime',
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

    public function record(): BelongsTo
    {
        return $this->belongsTo(Record::class);
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(config('geotrack.photos_disk'));
    }

    public function isUploaded(): bool
    {
        return $this->uploaded_at !== null;
    }

    /** URL temporário assinado; as fotografias nunca são públicas. */
    public function temporaryUrl(bool $thumb = false, int $minutes = 30): ?string
    {
        $key = $thumb ? ($this->thumb_key ?? $this->storage_key) : $this->storage_key;

        if (! $key || ! $this->isUploaded()) {
            return null;
        }

        $disk = static::disk();

        if ($disk->providesTemporaryUrls()) {
            return $disk->temporaryUrl($key, now()->addMinutes($minutes));
        }

        return \URL::temporarySignedRoute('photos.file', now()->addMinutes($minutes), [
            'photo' => $this->uuid,
            'thumb' => (int) $thumb,
        ]);
    }

    public static function storageKeyFor(Project $project, Record $record, string $photoUuid, string $ext = 'jpg'): string
    {
        return "projects/{$project->uuid}/records/{$record->uuid}/{$photoUuid}.{$ext}";
    }
}
