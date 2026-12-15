<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Duplicates;
use App\Models\Project;
use App\Models\Record;
use App\Models\User;
use App\Services\Records\DuplicateFinder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class DuplicatesTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private User $nuno;

    private Project $sv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->nuno = $this->technician(['name' => 'Nuno']);
        $this->sv = $this->saoVicente([$this->nuno]);
    }

    /** Registo a $north metros a norte de um ponto fixo (1 m ≈ 0,000009° de latitude). */
    private function recordAt(Project $project, string $code, float $north, array $data = []): Record
    {
        return Record::create([
            'uuid' => (string) Str::uuid7(), 'project_id' => $project->id, 'user_id' => $this->nuno->id, 'code' => $code,
            'form_version_id' => $project->current_form_version_id, 'client_created_at' => '2026-10-06 09:00:00',
            'latitude' => 32.8000 + $north / 111_320, 'longitude' => -17.0400, 'form_data' => $data,
        ]);
    }

    public function test_records_closer_than_the_project_distance_are_listed_and_can_be_dismissed(): void
    {
        $this->assertSame(10, $this->sv->duplicateRadius()); // por omissão
        $a = $this->recordAt($this->sv, 'SV-2026-000001', 0, ['tipo' => 'vidrao']);
        $b = $this->recordAt($this->sv, 'SV-2026-000002', 6, ['tipo' => 'vidrao']);
        $this->recordAt($this->sv, 'SV-2026-000003', 40); // longe: não entra
        $this->recordAt($this->sv, 'SV-2026-000004', 3)->delete(); // apagado: não entra

        $pairs = app(DuplicateFinder::class)->pairs();
        $this->assertCount(1, $pairs);
        $this->assertSame([$a->id, $b->id], [$pairs[0]->a_id, $pairs[0]->b_id]);
        $this->assertEqualsWithDelta(6.0, $pairs[0]->distance, 0.3);

        Livewire::test(Duplicates::class)
            ->assertOk()
            ->assertSee('1 par por rever')
            ->assertSee('SV-2026-000001')
            ->assertSee('SV-2026-000002')
            ->assertSee('Respostas iguais')
            ->assertDontSee('SV-2026-000003')
            ->call('dismiss', $b->id, $a->id)
            ->assertNotified('Marcado como não duplicado')
            ->assertSee('Nenhum possível duplicado por rever.');

        $this->assertDatabaseHas('duplicate_dismissals', ['record_a_id' => $a->id, 'record_b_id' => $b->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'record.duplicate_dismissed']);
        $this->assertNotNull($a->fresh()); // nada é apagado
        $this->assertNotNull($b->fresh());
    }

    public function test_distance_is_per_project_and_zero_turns_it_off(): void
    {
        $vn = $this->saoVicente([$this->nuno], ['name' => 'Vendas Novas', 'code_prefix' => 'VN']);
        $this->recordAt($vn, 'VN-2026-000001', 0);
        $this->recordAt($vn, 'VN-2026-000002', 0); // vários contentores no mesmo ponto
        $this->recordAt($this->sv, 'SV-2026-000001', 0);
        $this->recordAt($this->sv, 'SV-2026-000002', 15);

        $this->assertCount(1, app(DuplicateFinder::class)->pairs()); // só VN (SV: 15 m > 10 m)

        $vn->update(['settings' => ['duplicate_radius_m' => 0]]);
        $this->sv->update(['settings' => ['duplicate_radius_m' => 20]]);
        $pairs = app(DuplicateFinder::class)->pairs();
        $this->assertCount(1, $pairs);
        $this->assertSame($this->sv->id, $pairs[0]->project_id);

        // registos de projetos diferentes nunca formam par
        Livewire::test(Duplicates::class)->assertSee('1 par por rever')->assertDontSee('VN-2026-000001');
    }

    public function test_app_receives_the_distance_in_the_project_settings(): void
    {
        $this->actingAs($this->nuno, 'sanctum');
        $this->postJson('/api/v1/sync/pull')
            ->assertOk()
            ->assertJsonPath('projects.0.settings.duplicate_radius_m', 10);
    }
}
