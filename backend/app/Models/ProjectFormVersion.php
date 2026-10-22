<?php

namespace App\Models;

use App\Enums\FormKind;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Snapshot imutável do formulário de um projeto, tal como é enviado para o mobile. */
class ProjectFormVersion extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['project_id', 'form', 'version', 'schema', 'published_by', 'published_at'];

    protected function casts(): array
    {
        return [
            'form' => FormKind::class,
            'schema' => 'array',
            'published_at' => 'datetime',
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

    /** Todos os campos do schema, achatados e indexados pela key. */
    public function fields(): array
    {
        return collect($this->schema['sections'] ?? [])
            ->flatMap(fn ($s) => $s['fields'] ?? [])
            ->keyBy('key')
            ->all();
    }
}
