<?php

namespace App\Services\Sync;

use App\Enums\ProjectRole;
use App\Models\Photo;
use App\Models\Project;
use App\Models\ProjectFormVersion;
use App\Models\ProjectMemberDeparture;
use App\Models\Record;
use App\Models\RecordRevision;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Forms\FormDataValidator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Recebe registos criados/alterados offline. Cada item é processado na sua própria
 * transação e é idempotente por uuid: reenviar o mesmo item nunca duplica nem
 * provoca falsos conflitos.
 *
 * Estados devolvidos por item: created | updated | unchanged | conflict | rejected.
 */
class PushService
{
    /** @var array<string, Project|null> */
    private array $projects = [];

    public function __construct(private FormDataValidator $validator, private ConflictNotifier $notifier) {}

    public function push(User $user, array $items, ?string $deviceId): array
    {
        $results = array_map(fn (array $item) => $this->pushOne($user, $item, $deviceId), $items);

        $this->notifier->notify($user, $results);

        return $results;
    }

    private function pushOne(User $user, array $item, ?string $deviceId): array
    {
        $uuid = $item['uuid'];
        $project = $this->project($item['project_uuid']);

        if (! $project || ! $this->canCollect($user, $project, $this->collectedAt($item))) {
            return $this->rejected($uuid, 'forbidden', 'Sem acesso a este projeto.');
        }

        try {
            return $this->apply($user, $item, $deviceId, $project, $uuid);
        } catch (UniqueConstraintViolationException) {
            // Dois envios simultâneos do mesmo registo novo (ex.: a app repetiu o pedido antes de receber a
            // resposta): o outro já o criou. Repete-se uma vez — agora segue o caminho normal (idempotente).
            return $this->apply($user, $item, $deviceId, $project, $uuid);
        }
    }

    private function apply(User $user, array $item, ?string $deviceId, Project $project, string $uuid): array
    {
        return DB::transaction(function () use ($user, $item, $deviceId, $project, $uuid) {
            $record = Record::withTrashed()->where('uuid', $uuid)->lockForUpdate()->first();

            if ($record && $record->project_id !== $project->id) {
                return $this->rejected($uuid, 'project_mismatch', 'O registo pertence a outro projeto.');
            }

            return $record
                ? $this->update($user, $project, $record, $item, $deviceId)
                : $this->create($user, $project, $item, $deviceId);
        });
    }

    private function create(User $user, Project $project, array $item, ?string $deviceId): array
    {
        $uuid = $item['uuid'];
        $clientCreatedAt = $this->date($item['client_created_at'] ?? null);

        if (! $project->acceptsRecordsCreatedAt($clientCreatedAt)) {
            return $this->rejected($uuid, 'project_closed', 'O projeto não aceita novos registos.');
        }

        $form = $this->formVersion($project, $item['form_version'] ?? null);

        if (! $form) {
            return $this->rejected($uuid, 'unknown_form_version', 'Versão do formulário desconhecida.');
        }

        $status = ($item['status'] ?? 'complete') === 'draft' ? 'draft' : 'complete';
        $result = $this->validator->validate($form, $item['form_data'] ?? [], $status === 'complete');

        if ($result['errors']) {
            return $this->rejected($uuid, 'validation', 'Dados inválidos.', $result['errors']);
        }

        $record = Record::create([
            'uuid' => $uuid,
            'project_id' => $project->id,
            'user_id' => $user->id,
            'code' => $project->allocateRecordCode(),
            'form_version_id' => $form->id,
            'form_data' => $result['data'],
            'status' => $status,
            'version' => 1,
            'device_id' => $deviceId,
            'client_created_at' => $clientCreatedAt,
            'client_updated_at' => $this->date($item['client_updated_at'] ?? null) ?? $clientCreatedAt,
            'synced_at' => now(),
            ...$this->location($item),
        ]);

        $this->syncPhotos($user, $project, $record, $item);

        AuditLogger::log('record.created', $record, $project, ['code' => $record->code], $user, $deviceId);

        return $this->accepted('created', $record);
    }

    private function update(User $user, Project $project, Record $record, array $item, ?string $deviceId): array
    {
        if (! $this->canEdit($user, $project, $record)) {
            return $this->rejected($record->uuid, 'forbidden', 'Sem permissão para alterar este registo.');
        }

        $form = $this->formVersion($project, $item['form_version'] ?? null) ?? $record->formVersion;
        $status = ($item['status'] ?? $record->status) === 'draft' ? 'draft' : 'complete';
        $result = $this->validator->validate($form, $item['form_data'] ?? [], $status === 'complete');

        if ($result['errors']) {
            return $this->rejected($record->uuid, 'validation', 'Dados inválidos.', $result['errors']);
        }

        $incoming = ['form_data' => $result['data'], 'status' => $status, ...$this->location($item)];
        $wantsDelete = (bool) ($item['deleted'] ?? false);

        // Reenvio de algo já aplicado (resposta anterior perdida na rede).
        if ($this->sameContent($record, $incoming) && $wantsDelete === $record->trashed()) {
            $this->syncPhotos($user, $project, $record, $item);

            return $this->accepted('unchanged', $record);
        }

        $baseVersion = (int) ($item['base_version'] ?? 1);

        if ($baseVersion < $record->version) {
            RecordRevision::create([
                'record_id' => $record->id,
                'user_id' => $user->id,
                'version' => $record->version,
                'base_version' => $baseVersion,
                'kind' => RecordRevision::KIND_CONFLICT,
                'form_data' => $incoming['form_data'],
                'location' => array_diff_key($incoming, ['form_data' => 1, 'status' => 1]),
                'device_id' => $deviceId,
            ]);
            $record->forceFill(['has_conflict' => true])->save();
            $this->syncPhotos($user, $project, $record, $item);

            AuditLogger::log('record.conflict', $record, $project, ['base_version' => $baseVersion], $user, $deviceId);

            return $this->accepted('conflict', $record);
        }

        RecordRevision::create([
            'record_id' => $record->id,
            'user_id' => $record->user_id,
            'version' => $record->version,
            'kind' => RecordRevision::KIND_UPDATE,
            'form_data' => $record->form_data,
            'location' => $record->locationSnapshot(),
        ]);

        $before = $record->form_data;

        $record->fill($incoming + [
            'form_version_id' => $form->id,
            'client_updated_at' => $this->date($item['client_updated_at'] ?? null),
            'device_id' => $deviceId,
            'synced_at' => now(),
        ]);
        $record->version++;
        $record->save();

        if ($wantsDelete && ! $record->trashed()) {
            $record->delete();
        } elseif (! $wantsDelete && $record->trashed()) {
            $record->restore();
        }

        $this->syncPhotos($user, $project, $record, $item);

        AuditLogger::log($wantsDelete ? 'record.deleted' : 'record.updated', $record, $project, [
            'before' => array_diff_assoc(array_map('json_encode', $before), array_map('json_encode', $record->form_data)),
        ], $user, $deviceId);

        return $this->accepted('updated', $record);
    }

    /** Metadados das fotos (o ficheiro segue por POST /photos/{uuid}/file). */
    private function syncPhotos(User $user, Project $project, Record $record, array $item): void
    {
        foreach ($item['photos'] ?? [] as $p) {
            $photo = Photo::withTrashed()->firstOrNew(['uuid' => $p['uuid']]);

            if ($photo->exists && $photo->record_id !== $record->id) {
                continue; // uuid pertence a outro registo: ignorar em vez de mover
            }

            $photo->fill([
                'project_id' => $project->id,
                'record_id' => $record->id,
                'user_id' => $photo->user_id ?? $user->id,
                'position' => $p['position'] ?? 0,
                'is_primary' => (bool) ($p['is_primary'] ?? false),
                'field_key' => $p['field_key'] ?? null,
                'latitude' => $p['latitude'] ?? null,
                'longitude' => $p['longitude'] ?? null,
                'captured_at' => $this->date($p['captured_at'] ?? null),
                'sha256' => $photo->isUploaded() ? $photo->sha256 : ($p['sha256'] ?? null),
                'mime_type' => $p['mime_type'] ?? 'image/jpeg',
                'width' => $p['width'] ?? null,
                'height' => $p['height'] ?? null,
            ]);
            $photo->save();

            if ($photo->trashed()) {
                $photo->restore();
            }
        }

        if (! empty($item['deleted_photos'])) {
            $record->photos()->whereIn('uuid', $item['deleted_photos'])->get()->each->delete();
        }

        Photo::assignNumbers($record); // fotos novas: SV-…-000040-3, pela hora em que foram tiradas
    }

    private function accepted(string $status, Record $record): array
    {
        return [
            'uuid' => $record->uuid,
            'status' => $status,
            'code' => $record->code,
            'version' => $record->version,
            'has_conflict' => $record->has_conflict,
            'photos_to_upload' => $record->photos()->whereNull('uploaded_at')->pluck('uuid')->all(),
            // número de cada foto (a app mostra o código SV-…-000040-1 logo após enviar)
            'photo_numbers' => (object) $record->photos()->whereNotNull('number')->pluck('number', 'uuid')->all(),
        ];
    }

    private function rejected(string $uuid, string $reason, string $message, array $errors = []): array
    {
        return array_filter([
            'uuid' => $uuid,
            'status' => 'rejected',
            'reason' => $reason,
            'message' => $message,
            'errors' => $errors ?: null,
        ]);
    }

    private function sameContent(Record $record, array $incoming): bool
    {
        $current = [
            'form_data' => $record->form_data,
            'status' => $record->status,
            ...array_intersect_key($record->locationSnapshot(), $incoming),
        ];
        $current['location_timestamp'] = $record->location_timestamp?->utc()->toIso8601String();
        $incoming['location_timestamp'] = $incoming['location_timestamp']?->utc()->toIso8601String();

        return $this->canonical($current) === $this->canonical($incoming);
    }

    private function canonical(array $a): string
    {
        ksort($a);
        $a['form_data'] = collect($a['form_data'] ?? [])->sortKeys()->all();
        foreach (['latitude', 'longitude', 'gps_accuracy', 'altitude'] as $k) {
            $a[$k] = isset($a[$k]) ? round((float) $a[$k], 7) : null;
        }

        return json_encode($a);
    }

    private function location(array $item): array
    {
        return [
            'latitude' => $item['latitude'] ?? null,
            'longitude' => $item['longitude'] ?? null,
            'gps_accuracy' => $item['gps_accuracy'] ?? null,
            'altitude' => $item['altitude'] ?? null,
            'location_timestamp' => $this->date($item['location_timestamp'] ?? null),
            'location_source' => ($item['location_source'] ?? 'gps') === 'manual' ? 'manual' : 'gps',
        ];
    }

    private function project(string $uuid): ?Project
    {
        return $this->projects[$uuid] ??= Project::where('uuid', $uuid)->first();
    }

    private function formVersion(Project $project, mixed $version): ?ProjectFormVersion
    {
        if ($version === null) {
            return null;
        }

        return $project->formVersions()->where('version', (int) $version)->first();
    }

    /**
     * Pode recolher agora, ou recolheu antes de ser removido / passado a Consulta (dados offline ainda por enviar).
     * Para um registo que já existe conta a data guardada no servidor, não a enviada.
     */
    private function canCollect(User $user, Project $project, ?Carbon $collectedAt): bool
    {
        return $user->isAdmin()
            || ($user->roleIn($project)?->canCollect() ?? false)
            || ProjectMemberDeparture::collectedBeforeLeaving($user, $project, $collectedAt);
    }

    private function collectedAt(array $item): ?Carbon
    {
        $stored = Record::withTrashed()->where('uuid', $item['uuid'])->value('client_created_at');

        return $stored ? Carbon::parse($stored) : $this->date($item['client_created_at'] ?? null);
    }

    private function canEdit(User $user, Project $project, Record $record): bool
    {
        return $user->isAdmin()
            || $record->user_id === $user->id
            || $user->roleIn($project) === ProjectRole::Manager;
    }

    private function date(mixed $v): ?Carbon
    {
        return $v ? Carbon::parse($v) : null;
    }
}
