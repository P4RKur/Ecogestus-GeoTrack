<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Papel "Gestor" num projeto, para contas com perfil de técnico (sem acesso ao painel). */
class ProjectManagerRoleTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function scenario(): array
    {
        [$carlos, $chefe] = [$this->technician(), $this->technician()];
        $project = $this->saoVicente([$carlos], ['settings' => ['technicians_see_all_records' => false]]);
        $project->members()->attach($chefe->id, ['role' => ProjectRole::Manager->value]);

        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]])->assertOk();

        return [$project, $carlos, $chefe, $payload];
    }

    public function test_manager_receives_team_records_even_when_setting_hides_them(): void
    {
        [$project, , $chefe] = $this->scenario();
        $joao = $this->technician();
        $project->members()->attach($joao->id, ['role' => ProjectRole::Technician->value]);

        Sanctum::actingAs($chefe);
        $this->postJson('/api/v1/sync/pull')
            ->assertJsonCount(1, 'records')
            ->assertJsonPath('projects.0.my_role', 'manager');

        Sanctum::actingAs($joao);
        $this->postJson('/api/v1/sync/pull')->assertJsonCount(0, 'records');
    }

    public function test_manager_can_correct_a_team_record_but_technician_cannot(): void
    {
        [$project, , $chefe, $payload] = $this->scenario();

        Sanctum::actingAs($chefe);
        $this->postJson('/api/v1/sync/push', ['records' => [
            array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'Corrigido']]),
        ]])->assertJsonPath('results.0.status', 'updated');

        $record = Record::firstOrFail();
        $this->assertSame('Corrigido', $record->form_data['localidade']);
        $this->assertNotSame($chefe->id, $record->user_id, 'O autor do registo mantém-se.');
    }

    public function test_viewer_cannot_create_records(): void
    {
        $viewer = $this->technician();
        $project = $this->saoVicente();
        $project->members()->attach($viewer->id, ['role' => ProjectRole::Viewer->value]);

        Sanctum::actingAs($viewer);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project)]])
            ->assertJsonPath('results.0.reason', 'forbidden');
    }
}
