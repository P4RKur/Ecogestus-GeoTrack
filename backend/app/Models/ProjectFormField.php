<?php

namespace App\Models;

use App\Enums\FieldType;
use App\Enums\FormKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Rascunho editável de um campo do formulário; publicado em ProjectFormVersion. */
class ProjectFormField extends Model
{
    protected $fillable = [
        'project_id', 'form', 'section_key', 'section_label', 'field_key', 'label', 'type',
        'required', 'options', 'config', 'conditional_logic', 'help_text', 'order', 'active',
    ];

    protected function casts(): array
    {
        return [
            'form' => FormKind::class,
            'type' => FieldType::class,
            'required' => 'boolean',
            'options' => 'array',
            'config' => 'array',
            'conditional_logic' => 'array',
            'active' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
