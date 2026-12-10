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
            'number' => 'integer',
        ];
    }

    /**
     * Código da fotografia: código do registo + número (SV-2026-000040-1). O número é dado pelo servidor
     * (assignNumbers) e nunca muda; o código acompanha o do registo se este mudar.
     */
    public function code(?string $recordCode = null): string
    {
        $recordCode ??= ($this->relationLoaded('record')
            ? $this->record?->code
            : Record::withTrashed()->whereKey($this->record_id)->value('code')) ?? '—';

        return $this->number ? "{$recordCode}-{$this->number}" : $recordCode;
    }

    /** Nome do ficheiro ao descarregar: SV-2026-000040-1.jpg. */
    public function downloadName(?string $recordCode = null): string
    {
        $ext = match ($this->mime_type) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/heic' => 'heic',
            default => 'jpg',
        };

        return preg_replace('/[^A-Za-z0-9._-]/', '_', $this->code($recordCode)).'.'.$ext;
    }

    /**
     * Numera as fotografias ainda sem número de um registo, pela ordem em que foram tiradas, a seguir ao maior
     * número que o registo já tem (o mesmo critério da migração que numerou as antigas). Chamar dentro da
     * transação que bloqueia o registo.
     */
    public static function assignNumbers(Record $record): void
    {
        $next = (int) static::withTrashed()->where('record_id', $record->id)->max('number');

        $ids = static::withTrashed()
            ->where('record_id', $record->id)
            ->whereNull('number')
            ->orderByRaw('coalesce(captured_at, created_at)')
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            static::withTrashed()->whereKey($id)->toBase()->update(['number' => ++$next]);
        }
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
    public function temporaryUrl(bool $thumb = false, int $minutes = 30, bool $download = false): ?string
    {
        $key = $thumb ? ($this->thumb_key ?? $this->storage_key) : $this->storage_key;

        if (! $key || ! $this->isUploaded()) {
            return null;
        }

        $disk = static::disk();

        if ($disk->providesTemporaryUrls()) {
            // o ficheiro guardado chama-se <uuid>.jpg; quem o descarrega recebe SV-2026-000040-1.jpg
            return $disk->temporaryUrl($key, now()->addMinutes($minutes), $thumb ? [] : [
                'ResponseContentDisposition' => static::disposition($download, $this->downloadName()),
            ]);
        }

        return \URL::temporarySignedRoute('photos.file', now()->addMinutes($minutes), array_filter([
            'photo' => $this->uuid,
            'thumb' => (int) $thumb,
            'download' => $download ? 1 : null,
        ], fn ($v) => $v !== null));
    }

    public static function disposition(bool $download, string $name): string
    {
        return ($download ? 'attachment' : 'inline').'; filename="'.$name.'"';
    }

    /**
     * URL assinado que se mantém igual durante a hora (expira no início da hora seguinte + 1 h):
     * a Galeria volta a desenhar a página ao filtrar e o browser reaproveita as imagens já carregadas.
     */
    public function stableUrl(bool $thumb = false, bool $download = false): ?string
    {
        if (! $this->storage_key || ! $this->isUploaded()) {
            return null;
        }
        // S3: URL temporário do próprio armazenamento. Disco local (mesmo com "serve"): a nossa rota,
        // que gera a miniatura na primeira vez.
        if (config('filesystems.disks.'.config('geotrack.photos_disk').'.driver') === 's3') {
            return $this->temporaryUrl($thumb, 60, $download);
        }

        return \URL::temporarySignedRoute('photos.file', now()->addHours(2)->startOfHour(), array_filter([
            'photo' => $this->uuid,
            'thumb' => (int) $thumb,
            'download' => $download ? 1 : null, // descarrega como SV-2026-000040-1.jpg
        ], fn ($v) => $v !== null));
    }

    public static function storageKeyFor(Project $project, Record $record, string $photoUuid, string $ext = 'jpg'): string
    {
        return "projects/{$project->uuid}/records/{$record->uuid}/{$photoUuid}.{$ext}";
    }
}
