<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class TrackApiTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    /** Caso "andar, parar 5 min, andar" de docs/fixtures/tracks.json. */
    private function fixturePoints(string $name = 'andar, parar 5 min, andar'): array
    {
        $cases = json_decode(file_get_contents(base_path('../docs/fixtures/tracks.json')), true);

        return collect($cases)->firstWhere('name', $name)['points'];
    }

    private function payload($project, array $overrides = []): array
    {
        $points = $this->fixturePoints();

        return $overrides + [
            'uuid' => (string) Str::uuid7(),
            'project_uuid' => $project->uuid,
            'device_id' => 'dev-1',
            'started_at' => $points[0]['t'],
            'ended_at' => end($points)['t'],
            'points' => $points,
        ];
    }

    public function test_finished_track_is_stored_with_server_computed_stats(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $res = $this->postJson('/api/v1/tracks', $this->payload($project))
            ->assertOk()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('stats.stops', 1);

        $track = Track::firstOrFail();
        $this->assertSame($carlos->id, $track->user_id);
        $this->assertSame(181, $track->points_count);
        $this->assertSame(181, $track->points()->count());
        $this->assertEqualsWithDelta(836, $track->distance_m, 60);
        $this->assertSame(900, $track->duration_s);
        $this->assertSame(['moving', 'stopped', 'moving'], $track->segments()->pluck('state')->all());
        $stop = $track->stopSegments()->first();
        $this->assertNotNull($stop->latitude);
        $this->assertEqualsWithDelta(16.8898, $stop->latitude, 0.001);
        $this->assertGreaterThan(0, $res->json('stats.avg_speed_kmh'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'track.created']);
    }

    public function test_resending_is_idempotent(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->payload($project);

        $this->postJson('/api/v1/tracks', $payload)->assertJsonPath('status', 'created');
        $this->postJson('/api/v1/tracks', $payload)->assertJsonPath('status', 'unchanged');

        $this->assertSame(1, Track::count());
        $this->assertSame(181, Track::first()->points()->count());
    }

    public function test_technician_outside_project_is_refused(): void
    {
        $project = $this->saoVicente();
        Sanctum::actingAs($this->technician());

        $this->postJson('/api/v1/tracks', $this->payload($project))
            ->assertStatus(422)
            ->assertJsonPath('reason', 'forbidden');
        $this->assertSame(0, Track::count());
    }

    public function test_archived_project_only_accepts_tracks_started_before_archiving(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $project->forceFill(['archived_at' => '2026-10-01 00:00:00', 'status' => ProjectStatus::Completed])->save();
        Sanctum::actingAs($carlos);

        // o percurso do fixture é de 2026-10-02 → depois do arquivo
        $this->postJson('/api/v1/tracks', $this->payload($project))->assertJsonPath('reason', 'project_closed');
    }

    public function test_empty_track_is_accepted_with_zero_stats(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $this->postJson('/api/v1/tracks', $this->payload($project, ['points' => []]))
            ->assertOk()
            ->assertJsonPath('stats.distance_m', 0);
    }

    public function test_invalid_points_are_rejected_by_validation(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $this->postJson('/api/v1/tracks', $this->payload($project, ['points' => [['t' => 'x', 'lat' => 200, 'lng' => 0]]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['points.0.t', 'points.0.lat']);
    }
}
