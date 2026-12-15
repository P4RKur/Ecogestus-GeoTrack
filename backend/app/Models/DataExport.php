<?php

namespace App\Models;

use App\Services\Export\ExportRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Exportação de registos pedida no painel e feita em segundo plano (fase 5).
 *
 * @property array{project_ids: int[], from: ?string, until: ?string, user_id: ?int, labels: bool} $params
 */
class DataExport extends Model
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const READY = 'ready';

    public const FAILED = 'failed';

    public const EXPIRED = 'expired';

    /** Dias que o ficheiro fica disponível para descarregar. */
    public const KEEP_DAYS = 7;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'finished_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Formato do ZIP com as fotografias (PhotosExporter); os outros são de registos (RecordsExporter). */
    public const PHOTOS = 'zip';

    public function isPhotos(): bool
    {
        return $this->format === self::PHOTOS;
    }

    /** "fotografias" ou "registos", para o número que acompanha a exportação. */
    public function countUnit(): string
    {
        return $this->isPhotos() ? 'fotografias' : 'registos';
    }

    public function isPending(): bool
    {
        return in_array($this->status, [self::QUEUED, self::RUNNING], true);
    }

    public function isDownloadable(): bool
    {
        return $this->status === self::READY && $this->path && Storage::disk('local')->exists($this->path);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::QUEUED => 'Na fila',
            self::RUNNING => 'A preparar',
            self::READY => 'Pronto',
            self::FAILED => 'Falhou',
            self::EXPIRED => 'Expirado',
            default => $this->status,
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::READY => 'success',
            self::FAILED => 'danger',
            self::QUEUED, self::RUNNING => 'warning',
            default => 'gray',
        };
    }

    public function downloadUrl(): string
    {
        return route('exports.download', $this);
    }

    public function toRequest(): ExportRequest
    {
        $p = $this->params;

        return new ExportRequest(
            projects: Project::whereIn('id', $p['project_ids'] ?? [])->orderBy('name')->get(),
            format: $this->format,
            from: filled($p['from'] ?? null) ? Carbon::parse($p['from']) : null,
            until: filled($p['until'] ?? null) ? Carbon::parse($p['until']) : null,
            userId: $p['user_id'] ?? null,
            labels: (bool) ($p['labels'] ?? true),
        );
    }
}
