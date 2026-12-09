<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Fase 2: o que foi recolhido antes de uma alteração na equipa não se perde; a app ressincroniza quando deve. */
class MemberChangesTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_removed_technician_can_still_send_what_was_collected_before(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);

        $this->travelTo(now()->subHour());
        $before = $this->recordPayload($project, ['client_created_at' => now()->toIso8601String()]);
        $this->travelBack();

        $project->members()->detach($carlos->id); // removido no painel

        Sanctum::actingAs($carlos);
        $after = $this->recordPayload($project, ['client_created_at' => now()->addMinute()->toIso8601String()]);
        $res = $this->postJson('/api/v1/sync/push', ['records' => [$before, $after]])->assertOk();

        $this->assertSame('created', $res->json('results.0.status'));
        $this->assertSame('rejected', $res->json('results.1.status'));
        $this->assertSame('forbidden', $res->json('results.1.reason'));
    }

    public function test_changing_to_viewer_keeps_earlier_work_and_bumps_the_sync_epoch(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $earlier = $this->recordPayload($project, ['client_created_at' => now()->subHour()->toIso8601String()]);

        $project->members()->updateExistingPivot($carlos->id, ['role' => ProjectRole::Viewer->value]);

        $this->assertSame(1, $project->fresh()->sync_epoch);
        $this->assertDatabaseHas('project_member_departures', ['user_id' => $carlos->id, 'previous_role' => 'technician']);

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$earlier]])->assertJsonPath('results.0.status', 'created');
    }

    public function test_track_started_before_removal_is_accepted(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $project->members()->detach($carlos->id);

        Sanctum::actingAs($carlos);
        $start = now()->subHours(2);
        $this->postJson('/api/v1/tracks', [
            'uuid' => (string) \Illuminate\Support\Str::uuid7(),
            'project_uuid' => $project->uuid,
            'started_at' => $start->toIso8601String(),
            'ended_at' => $start->copy()->addMinutes(10)->toIso8601String(),
            'points' => [],
        ])->assertOk()->assertJsonPath('status', 'created');
    }

    public function test_visibility_setting_change_bumps_epoch_and_pull_reports_it(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $this->assertSame(0, (int) $project->fresh()->sync_epoch);

        $project->update(['settings' => ['technicians_see_all_records' => false] + ($project->settings ?? [])]);
        $project->update(['settings' => ['max_photos' => 5] + ($project->fresh()->settings ?? [])]); // não mexe na visibilidade

        $this->assertSame(1, $project->fresh()->sync_epoch);

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/pull', [])->assertOk()->assertJsonPath('projects.0.sync_epoch', 1);
    }

    public function test_moving_records_bumps_both_projects(): void
    {
        $carlos = $this->technician();
        $from = $this->saoVicente([$carlos]);
        $to = $this->saoVicente([$carlos], ['name' => 'Destino', 'code_prefix' => 'DS']);
        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($from)]])->assertOk();
        $code = Record::firstOrFail()->code;

        $this->artisan('geotrack:move-records', ['from' => $from->id, 'to' => $to->id, 'codes' => [$code]])->assertSuccessful();

        $this->assertSame([1, 1], Project::whereKey([$from->id, $to->id])->orderBy('id')->pluck('sync_epoch')->all());
    }
}
