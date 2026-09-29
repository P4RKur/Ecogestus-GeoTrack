<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Services\Audit\AuditLogger;
use Filament\Resources\Pages\EditRecord;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['settings'] = array_merge(Project::DEFAULT_SETTINGS, $data['settings'] ?? []);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['settings'] = collect($data['settings'] ?? [])
            ->map(fn ($v, $k) => is_bool(Project::DEFAULT_SETTINGS[$k] ?? null) ? (bool) $v : (int) $v)
            ->all();

        return $data;
    }

    protected function afterSave(): void
    {
        AuditLogger::log('project.updated', $this->record, changes: array_keys($this->record->getChanges()));
    }

    protected function getRedirectUrl(): string
    {
        return ProjectResource::getUrl('view', ['record' => $this->record]);
    }
}
