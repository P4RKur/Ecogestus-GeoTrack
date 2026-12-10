<?php

namespace App\Http\Resources;

use App\Models\Photo;
use App\Models\Record;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Record */
class RecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->trashed()) {
            return ['uuid' => $this->uuid, 'deleted' => true, 'sync_seq' => $this->sync_seq];
        }

        return [
            'uuid' => $this->uuid,
            'project_uuid' => $this->project->uuid,
            'code' => $this->code,
            'user' => ['uuid' => $this->user->uuid, 'name' => $this->user->name],
            'form_version' => $this->formVersion?->version,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'gps_accuracy' => $this->gps_accuracy,
            'altitude' => $this->altitude,
            'location_timestamp' => $this->location_timestamp?->toIso8601String(),
            'location_source' => $this->location_source,
            'form_data' => (object) $this->form_data,
            'status' => $this->status,
            'version' => $this->version,
            'has_conflict' => $this->has_conflict,
            'client_created_at' => $this->client_created_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'sync_seq' => $this->sync_seq,
            'photos' => $this->photos->map(fn (Photo $p) => [
                'uuid' => $p->uuid,
                'number' => $p->number,
                'code' => $p->code($this->code),
                'position' => $p->position,
                'is_primary' => $p->is_primary,
                'field_key' => $p->field_key,
                'captured_at' => $p->captured_at?->toIso8601String(),
                'uploaded' => $p->isUploaded(),
            ])->values(),
        ];
    }
}
