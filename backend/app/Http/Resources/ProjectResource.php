<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Project */
class ProjectResource extends JsonResource
{
    private ?string $role = null;

    public function withRole(?string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'description' => $this->description,
            'client' => $this->client,
            'country' => $this->country,
            'municipality' => $this->municipality,
            'location' => $this->location,
            'code_prefix' => $this->code_prefix,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'status' => $this->status->value,
            'open_for_collection' => $this->isOpenForCollection(),
            'settings' => array_merge(Project::DEFAULT_SETTINGS, $this->settings ?? []),
            'form_version_uuid' => $this->currentFormVersion?->uuid,
            'my_role' => $this->role,
            'my_records_count' => $this->whenCounted('records'),
        ];
    }
}
