<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class SyncPullTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_technician_only_receives_assigned_projects_with_forms(): void
    {
        $carlos = $this->technician();
        $mine = $this->saoVicente([$carlos]);
        $this->saoVicente([], ['name' => 'Faro — HORECA 2026', 'code_prefix' => 'FA']);
        $this->saoVicente([$carlos], ['name' => 'Rascunho', 'code_prefix' => 'RA', 'status' => ProjectStatus::Draft]);
        Sanctum::actingAs($carlos);

        $res = $this->postJson('/api/v1/sync/pull')->assertOk()
            ->assertJsonCount(1, 'projects')
            ->assertJsonPath('projects.0.uuid', $mine->uuid)
            ->assertJsonPath('projects.0.my_role', 'technician')
            ->assertJsonPath('projects.0.open_for_collection', true)
            ->assertJsonCount(1, 'forms')
            ->assertJsonPath('forms.0.version', 1);

        $this->assertNotEmpty($res->json('forms.0.schema.sections'));

        // Formulário já conhecido não é reenviado
        $this->postJson('/api/v1/sync/pull', ['known_forms' => [$res->json('forms.0.uuid')]])
            ->assertJsonCount(0, 'forms');
    }

    public function test_records_are_incremental_by_project_cursor(): void
    {
        [$carlos, $joao] = [$this->technician(), $this->technician()];
        $project = $this->saoVicente([$carlos, $joao]);

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project)]]);

        Sanctum::actingAs($joao);
        $first = $this->postJson('/api/v1/sync/pull')->assertJsonCount(1, 'records');
        $cursors = $first->json('cursors');
        $this->assertGreaterThan(0, $cursors[$project->uuid]);

        $this->postJson('/api/v1/sync/pull', ['cursors' => $cursors])->assertJsonCount(0, 'records');

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project)]]);

        Sanctum::actingAs($joao);
        $this->postJson('/api/v1/sync/pull', ['cursors' => $cursors])->assertJsonCount(1, 'records');
    }

    public function test_setting_can_hide_colleagues_records(): void
    {
        [$carlos, $joao] = [$this->technician(), $this->technician()];
        $project = $this->saoVicente([$carlos, $joao], ['settings' => ['technicians_see_all_records' => false]]);

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project)]]);

        Sanctum::actingAs($joao);
        $this->postJson('/api/v1/sync/pull')->assertJsonCount(0, 'records');
    }

    public function test_deleted_records_come_as_tombstones(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]]);
        $cursors = $this->postJson('/api/v1/sync/pull')->json('cursors');

        $this->postJson('/api/v1/sync/push', ['records' => [$payload + ['base_version' => 1, 'deleted' => true]]]);

        $this->postJson('/api/v1/sync/pull', ['cursors' => $cursors])
            ->assertJsonPath('records.0.uuid', $payload['uuid'])
            ->assertJsonPath('records.0.deleted', true);
    }

    public function test_pagination_reports_has_more(): void
    {
        config(['geotrack.sync.pull_page_size' => 2]);
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [
            $this->recordPayload($project), $this->recordPayload($project), $this->recordPayload($project),
        ]]);

        $page1 = $this->postJson('/api/v1/sync/pull')->assertJsonCount(2, 'records')->assertJsonPath('has_more', true);
        $this->postJson('/api/v1/sync/pull', ['cursors' => $page1->json('cursors')])
            ->assertJsonCount(1, 'records')->assertJsonPath('has_more', false);
    }
}
