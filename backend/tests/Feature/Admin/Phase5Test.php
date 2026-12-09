<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Records\RecordResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\LastSeen;
use App\Filament\Widgets\StatsOverview;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Fase 5: conflitos no sino, pesquisa global e "Ativos hoje". */
class Phase5Test extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function push(array ...$records)
    {
        return $this->postJson('/api/v1/sync/push', ['device_id' => 'dev-1', 'records' => $records])->assertOk();
    }

    public function test_new_conflicts_notify_active_admins_once_per_push(): void
    {
        $admin = $this->admin();
        $inactive = User::factory()->create(['role' => UserRole::Admin, 'is_active' => false]);
        $carlos = $this->technician(['name' => 'Carlos Neto']);
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $a = $this->recordPayload($project);
        $b = $this->recordPayload($project);
        $this->push($a, $b);
        $this->push(
            array_replace_recursive($a, ['base_version' => 1, 'form_data' => ['localidade' => 'A1']]),
            array_replace_recursive($b, ['base_version' => 1, 'form_data' => ['localidade' => 'B1']]),
        );
        $this->assertSame(0, $admin->notifications()->count()); // atualizações normais não avisam

        // outro telemóvel, ainda na versão 1: dois conflitos no mesmo envio → um só aviso
        $this->push(
            array_replace_recursive($a, ['base_version' => 1, 'form_data' => ['localidade' => 'A2']]),
            array_replace_recursive($b, ['base_version' => 1, 'form_data' => ['localidade' => 'B2']]),
        )->assertJsonPath('results.0.status', 'conflict');

        $this->assertSame(1, $admin->notifications()->count());
        $data = $admin->notifications()->first()->data;
        $this->assertSame('2 novos conflitos para rever', $data['title']);
        $this->assertStringContainsString('Carlos Neto', $data['body']);
        // o sino do Filament filtra por data->>'format' (coluna JSON no PostgreSQL)
        $this->assertSame(1, $admin->notifications()->where('data->format', 'filament')->count());
        $this->assertSame(0, $inactive->notifications()->count());
        $this->assertSame(0, $carlos->notifications()->count());
    }

    public function test_global_search_finds_records_by_place_projects_and_team(): void
    {
        $carlos = $this->technician(['name' => 'Carlos Neto', 'email' => 'carlos@ecogestus.test']);
        $project = $this->saoVicente([$carlos], ['client' => 'Câmara de São Vicente']);
        Sanctum::actingAs($carlos);
        $this->push($this->recordPayload($project, ['form_data' => ['localidade' => 'Salamansa']]));

        $this->actingAs($this->admin());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $records = RecordResource::getGlobalSearchResults('salaman');
        $this->assertCount(1, $records);
        $this->assertSame('SV-2026-000001', $records->first()->title);
        $this->assertSame('Salamansa', $records->first()->details['Local']);
        $this->assertSame('Carlos Neto', $records->first()->details['Técnico']);
        $this->assertCount(1, RecordResource::getGlobalSearchResults('SV-2026'));
        $this->assertCount(0, RecordResource::getGlobalSearchResults('100%'));
        $this->assertCount(0, RecordResource::getGlobalSearchResults('localidade')); // nomes dos campos não contam

        $projects = ProjectResource::getGlobalSearchResults('Câmara');
        $this->assertCount(1, $projects);
        $this->assertStringContainsString('/admin/projetos/', $projects->first()->url);

        $people = UserResource::getGlobalSearchResults('carlos@eco');
        $this->assertCount(1, $people);
        $this->assertStringContainsString('tableSearch=carlos', $people->first()->url);
    }

    public function test_active_today_means_synced_today_in_lisbon(): void
    {
        Carbon::setTestNow('2026-12-09 15:00:00');
        $this->technician(['last_seen_at' => now()->subHour()]);
        $this->technician(['last_seen_at' => now()->subDays(2)]);
        $this->technician(['last_seen_at' => now()->subHour(), 'is_active' => false]);
        $this->technician();

        $this->assertSame(1, LastSeen::activeTodayQuery()->count());
        $this->assertSame('Hoje, 14:00', LastSeen::label(now()->subHour()));

        $this->actingAs($this->admin());
        Livewire::test(ManageUsers::class)->assertSee('1 pessoa ativa hoje')->assertSee('Hoje, 14:00')->assertSee('Nunca');
        Livewire::test(StatsOverview::class)->assertSee('1 ativos hoje');
    }
}
