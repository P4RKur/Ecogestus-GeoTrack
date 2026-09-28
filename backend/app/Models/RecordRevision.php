<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecordRevision extends Model
{
    public const KIND_UPDATE = 'update';

    public const KIND_CONFLICT = 'conflict';

    public const UPDATED_AT = null;

    protected $fillable = [
        'record_id', 'user_id', 'version', 'base_version', 'kind', 'form_data', 'location',
        'device_id', 'resolved_by', 'resolved_at', 'resolution',
    ];

    protected function casts(): array
    {
        return [
            'form_data' => 'array',
            'location' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(Record::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
