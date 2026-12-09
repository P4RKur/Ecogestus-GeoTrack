<?php

namespace App\Services\Records;

use App\Exceptions\ProjectRuleException;
use App\Models\Record;
use App\Models\RecordRevision;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Forms\FormDataValidator;
use Illuminate\Support\Facades\DB;

/**
 * Alterações feitas no painel. Cada alteração guarda a versão anterior (histórico),
 * incrementa `version` e chega aos telemóveis no próximo pull. Se um técnico tiver
 * editado o mesmo registo offline, o push dele fica como conflito (ARQUITETURA §6.4).
 */
class RecordEditor
{
    public function __construct(private FormDataValidator $validator) {}

    /**
     * @param  int|null  $expectedVersion  versão que o admin tinha à frente quando abriu o formulário. Se entretanto
     *                                     chegou outra alteração (ex.: sync do técnico), recusa em vez de a apagar sem rasto.
     */
    public function updateAnswers(Record $record, array $input, User $by, ?int $expectedVersion = null): void
    {
        $result = $this->validator->validate($record->formVersion, $input, $record->status === 'complete');

        if ($result['errors']) {
            throw new ProjectRuleException('Respostas inválidas: '.implode(', ', array_keys($result['errors'])).'.');
        }

        $expectedVersion ??= $record->version;

        DB::transaction(function () use ($record, $result, $by, $expectedVersion) {
            $current = Record::withTrashed()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();

            if ($current->version !== $expectedVersion) {
                throw new ProjectRuleException(
                    'O registo foi alterado entretanto (agora está na versão '.$current->version.'). '
                    .'Feche e volte a abrir para editar os dados atuais.'
                );
            }

            $record->setRawAttributes($current->getAttributes(), true);
            $before = $record->form_data;
            $this->snapshot($record);
            $record->form_data = $result['data'];
            $record->version++;
            $record->save();

            AuditLogger::log('record.updated_by_admin', $record, $record->project, [
                'changed' => array_keys(array_diff_assoc(
                    array_map('json_encode', $result['data'] + array_fill_keys(array_keys($before), null)),
                    array_map('json_encode', $before + array_fill_keys(array_keys($result['data']), null)),
                )),
            ], $by);
        });
    }

    /** Aceita a proposta em conflito (substitui os dados atuais) ou rejeita-a (mantém os atuais). */
    public function resolveConflict(RecordRevision $conflict, bool $accept, User $by): void
    {
        if ($conflict->kind !== RecordRevision::KIND_CONFLICT || $conflict->resolved_at !== null) {
            throw new ProjectRuleException('Este conflito já foi resolvido.');
        }

        DB::transaction(function () use ($conflict, $accept, $by) {
            $record = Record::whereKey($conflict->record_id)->lockForUpdate()->firstOrFail();

            if ($accept) {
                $this->snapshot($record);
                $record->form_data = $conflict->form_data;
                $record->fill(array_intersect_key($conflict->location ?? [], array_flip([
                    'latitude', 'longitude', 'gps_accuracy', 'altitude', 'location_timestamp', 'location_source',
                ])));
                $record->version++;
            }

            $conflict->forceFill([
                'resolved_by' => $by->id,
                'resolved_at' => now(),
                'resolution' => $accept ? 'accepted' : 'rejected',
            ])->save();

            $record->has_conflict = $record->pendingConflicts()->exists();
            $record->save();

            AuditLogger::log('record.conflict_resolved', $record, $record->project,
                ['resolution' => $accept ? 'accepted' : 'rejected', 'revision' => $conflict->id], $by);
        });
    }

    private function snapshot(Record $record): void
    {
        RecordRevision::create([
            'record_id' => $record->id,
            'user_id' => $record->user_id,
            'version' => $record->version,
            'kind' => RecordRevision::KIND_UPDATE,
            'form_data' => $record->form_data,
            'location' => $record->locationSnapshot(),
        ]);
    }
}
