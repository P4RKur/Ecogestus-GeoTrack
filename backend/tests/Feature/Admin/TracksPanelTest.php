<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\TracksRelationManager;
use App\Filament\Resources\Tracks\Pages\ListTracks;
use App\Filament\Resources\Tracks\Pages\ViewTrack;
use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class TracksPanelTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    public function test_track_list_detail_and_project_tab(): void
    {
        $carlos = $this->technician(['name' => 'Carlos Neto']);
        $project = $this->saoVicente([$carlos]);
        $points = collect(json_decode(file_get_contents(base_path('../docs/fixtures/tracks.json')), true))
            ->firstWhere('name', 'andar, parar 5 min, andar')['points'];

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/tracks', [
            'uuid' => (string) Str::uuid7(), 'project_uuid' => $project->uuid,
            'started_at' => $points[0]['t'], 'ended_at' => end($points)['t'], 'points' => $points,
        ])->assertOk();
        $track = Track::firstOrFail();

        $this->actingAs($this->admin());

        // "Em movimento" e "Parado" estão escondidos por omissão na lista (fase 3) e aparecem na ficha
        Livewire::test(ListTracks::class)->assertOk()->assertCanSeeTableRecords([$track])->assertSee('15 min');

        Livewire::test(ViewTrack::class, ['record' => $track->getRouteKey()])
            ->assertOk()
            ->assertSee('4 min 50 s')
            ->assertSee('Carlos Neto')
            ->assertSee('Parado')
            ->assertSee('Em movimento');

        Livewire::test(TracksRelationManager::class, ['ownerRecord' => $project, 'pageClass' => ViewProject::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$track]);
    }

    public function test_direction_arrows_only_on_moving_runs(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $points = collect(json_decode(file_get_contents(base_path('../docs/fixtures/tracks.json')), true))
            ->firstWhere('name', 'andar, parar 5 min, andar')['points'];

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/tracks', [
            'uuid' => (string) Str::uuid7(), 'project_uuid' => $project->uuid,
            'started_at' => $points[0]['t'], 'ended_at' => end($points)['t'], 'points' => $points,
        ])->assertOk();
        $track = Track::firstOrFail();

        // 2 troços em movimento (antes e depois da paragem); os pontos da paragem ficam de fora
        $runs = $track->movingRuns();
        $this->assertCount(2, $runs);
        $this->assertLessThan(count($points), array_sum(array_map('count', $runs)));
        $this->assertLessThanOrEqual(50, count($track->movingRuns(50)[0]));

        $this->actingAs($this->admin());
        Livewire::test(ViewTrack::class, ['record' => $track->getRouteKey()])
            ->assertSee('GeoTrackArrows.add', false)
            ->assertSee('sentido do percurso');
    }

    public function test_recompute_command_updates_stats_from_points(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $points = collect(json_decode(file_get_contents(base_path('../docs/fixtures/tracks.json')), true))
            ->firstWhere('name', 'percurso curto sem sair do sítio')['points'];

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/tracks', [
            'uuid' => (string) Str::uuid7(), 'project_uuid' => $project->uuid,
            'started_at' => $points[0]['t'], 'ended_at' => end($points)['t'], 'points' => $points,
        ])->assertOk()->assertJsonPath('stats.moving_s', 0)->assertJsonPath('stats.stops', 1);

        // simula estatísticas antigas (algoritmo anterior) e recalcula
        $track = Track::firstOrFail();
        $track->update(['moving_s' => 48, 'stopped_s' => 0, 'stops' => 0]);
        $track->segments()->update(['state' => 'moving']);

        $this->artisan('tracks:recompute')->expectsOutputToContain('1 percurso(s) alterado(s)')->assertSuccessful();
        $track->refresh();
        $this->assertSame(0, $track->moving_s);
        $this->assertSame(1, $track->stops);
        $this->assertSame(['stopped'], $track->segments()->pluck('state')->all());

        $this->artisan('tracks:recompute')->expectsOutputToContain('0 percurso(s) alterado(s)');
    }
}
