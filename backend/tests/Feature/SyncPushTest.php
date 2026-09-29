<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Record;
use App\Models\RecordRevision;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class SyncPushTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function push(array ...$records)
    {
        return $this->postJson('/api/v1/sync/push', ['device_id' => 'dev-1', 'records' => $records])->assertOk();
    }

    public function test_offline_record_is_created_with_server_code(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $payload = $this->recordPayload($project, ['photos' => [
            ['uuid' => (string) \Str::uuid7(), 'position' => 0, 'is_primary' => true],
            ['uuid' => (string) \Str::uuid7(), 'position' => 1],
        ]]);

        $this->push($payload)
            ->assertJsonPath('results.0.status', 'created')
            ->assertJsonPath('results.0.code', 'SV-2026-000001')
            ->assertJsonPath('results.0.version', 1)
            ->assertJsonCount(2, 'results.0.photos_to_upload');

        $record = Record::where('uuid', $payload['uuid'])->firstOrFail();
        $this->assertSame($carlos->id, $record->user_id);
        $this->assertSame(16.8864123, $record->latitude);
        $this->assertSame('Mindelo', $record->form_data['localidade']);
        $this->assertGreaterThan(0, $record->fresh()->sync_seq);
        $this->assertDatabaseHas('audit_logs', ['action' => 'record.created', 'subject_id' => $record->id]);
    }

    public function test_codes_are_sequential_per_project(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $this->push($this->recordPayload($project), $this->recordPayload($project))
            ->assertJsonPath('results.0.code', 'SV-2026-000001')
            ->assertJsonPath('results.1.code', 'SV-2026-000002');
    }

    public function test_resending_same_record_is_idempotent(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);

        $this->push($payload)->assertJsonPath('results.0.status', 'created');
        $this->push($payload)->assertJsonPath('results.0.status', 'unchanged')
            ->assertJsonPath('results.0.code', 'SV-2026-000001');

        $this->assertSame(1, Record::count());
    }

    public function test_retry_of_applied_update_is_not_a_conflict(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->push($payload);

        $edit = array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'Salamansa']]);
        $this->push($edit)->assertJsonPath('results.0.status', 'updated')->assertJsonPath('results.0.version', 2);
        $this->push($edit)->assertJsonPath('results.0.status', 'unchanged')->assertJsonPath('results.0.version', 2);
    }

    public function test_stale_edit_is_flagged_as_conflict_and_not_overwritten(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->push($payload);

        // Dispositivo A altera (v1 → v2)
        $this->push(array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'A']]));
        // Dispositivo B, offline, ainda baseado na v1
        $this->push(array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'B']]))
            ->assertJsonPath('results.0.status', 'conflict')
            ->assertJsonPath('results.0.has_conflict', true);

        $record = Record::firstOrFail();
        $this->assertSame('A', $record->form_data['localidade']);
        $this->assertTrue($record->has_conflict);
        $conflict = $record->pendingConflicts()->firstOrFail();
        $this->assertSame('B', $conflict->form_data['localidade']);
        $this->assertSame(1, RecordRevision::where('kind', 'update')->count());
    }

    public function test_hidden_conditional_fields_are_dropped_and_visible_required_ones_enforced(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        // separa_vidro=false → vidro_armazenamento oculto: é descartado
        $ok = $this->recordPayload($project, ['form_data' => ['vidro_armazenamento' => 'caixas', 'lixo' => 1]]);
        $this->push($ok)->assertJsonPath('results.0.status', 'created');
        $this->assertArrayNotHasKey('vidro_armazenamento', Record::firstOrFail()->form_data);
        $this->assertArrayNotHasKey('lixo', Record::firstOrFail()->form_data);

        // tipo_local=horeca → horeca_nome e horeca_tipo_atividade obrigatórios
        $bad = $this->recordPayload($project, ['form_data' => ['tipo_local' => 'horeca']]);
        $this->push($bad)
            ->assertJsonPath('results.0.status', 'rejected')
            ->assertJsonPath('results.0.reason', 'validation')
            ->assertJsonStructure(['results' => [['errors' => ['horeca_nome', 'horeca_tipo_atividade']]]]);
    }

    /** Regressão do registo SV-CN-0002 recusado no telemóvel (enchimento/capacidade). */
    public function test_numeric_option_values_from_the_app_are_accepted(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $this->push($this->recordPayload($project, ['form_data' => [
            'contentor_enchimento' => '50',
            'contentor_capacidade' => '240',
        ]]))->assertJsonPath('results.0.status', 'created');

        $this->assertSame('240', Record::firstOrFail()->form_data['contentor_capacidade']);
    }

    public function test_draft_records_skip_required_validation(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $this->push($this->recordPayload($project, ['status' => 'draft', 'form_data' => ['tipo_local' => 'horeca']]))
            ->assertJsonPath('results.0.status', 'created');
    }

    public function test_technician_cannot_push_to_unassigned_project(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente();
        Sanctum::actingAs($carlos);

        $this->push($this->recordPayload($project))
            ->assertJsonPath('results.0.status', 'rejected')
            ->assertJsonPath('results.0.reason', 'forbidden');
    }

    public function test_technician_cannot_edit_colleagues_record(): void
    {
        [$carlos, $joao] = [$this->technician(), $this->technician()];
        $project = $this->saoVicente([$carlos, $joao]);
        $payload = $this->recordPayload($project);

        Sanctum::actingAs($carlos);
        $this->push($payload);

        Sanctum::actingAs($joao);
        $this->push(array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'X']]))
            ->assertJsonPath('results.0.reason', 'forbidden');
    }

    public function test_archived_project_only_accepts_records_created_before_archiving(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $project->forceFill(['archived_at' => '2026-10-05 12:00:00', 'status' => ProjectStatus::Completed])->save();
        Sanctum::actingAs($carlos);

        $this->push(
            $this->recordPayload($project, ['client_created_at' => '2026-10-04T09:00:00Z']),
            $this->recordPayload($project, ['client_created_at' => '2026-10-06T09:00:00Z']),
        )
            ->assertJsonPath('results.0.status', 'created')
            ->assertJsonPath('results.1.reason', 'project_closed');
    }

    public function test_delete_is_a_soft_delete(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->push($payload);

        $this->push($payload + ['base_version' => 1, 'deleted' => true])->assertJsonPath('results.0.status', 'updated');

        $this->assertSoftDeleted('records', ['uuid' => $payload['uuid']]);
    }
}
