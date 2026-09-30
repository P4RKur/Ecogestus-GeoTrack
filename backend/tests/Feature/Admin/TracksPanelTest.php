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

        Livewire::test(ListTracks::class)->assertOk()->assertCanSeeTableRecords([$track])->assertSee('15 min')->assertSee('4 min 50 s');

        Livewire::test(ViewTrack::class, ['record' => $track->getRouteKey()])
            ->assertOk()
            ->assertSee('Carlos Neto')
            ->assertSee('Parado')
            ->assertSee('Em movimento');

        Livewire::test(TracksRelationManager::class, ['ownerRecord' => $project, 'pageClass' => ViewProject::class])
            ->assertOk()
            ->assertCanSeeTableRecords([$track]);
    }
}
