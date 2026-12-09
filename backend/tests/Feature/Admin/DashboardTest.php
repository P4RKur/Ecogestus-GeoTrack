<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Records\Pages\ListRecords;
use App\Filament\Widgets\ActiveProjects;
use App\Filament\Widgets\OperationStatus;
use App\Filament\Widgets\RecordsActivity;
use App\Filament\Widgets\StatsOverview;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** Fase 3: painel e listagens com o desenho do Figma, só com dados reais. */
class DashboardTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function pushRecords(array $payloads, $user): void
    {
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/sync/push', ['records' => $payloads])->assertOk();
    }

    public function test_dashboard_counts_by_collection_day_not_by_arrival(): void
    {
        $carlos = $this->technician(['name' => 'Carlos Neto']);
        $project = $this->saoVicente([$carlos]);
        // recolhido há 3 dias, sincronizado hoje; e um recolhido há 20 dias
        $this->pushRecords([
            $this->recordPayload($project, ['client_created_at' => now()->subDays(3)->toIso8601String()]),
            $this->recordPayload($project, ['client_created_at' => now()->subDays(20)->toIso8601String()]),
        ], $carlos);

        $this->actingAs($this->admin());

        Livewire::test(Dashboard::class)->assertOk()->assertSee('Visão geral')->assertSee('Novo projeto');
        Livewire::test(StatsOverview::class)->assertSee('+1 nos últimos 7 dias');

        $week = Livewire::test(RecordsActivity::class)->instance();
        $data = (fn () => $this->getData())->call($week);
        $this->assertCount(7, $data['labels']);
        $this->assertSame(1, array_sum($data['datasets'][0]['data']));

        $month = Livewire::test(RecordsActivity::class)->set('filter', '30')->instance();
        $this->assertSame(2, array_sum((fn () => $this->getData())->call($month)['datasets'][0]['data']));

        Livewire::test(ActiveProjects::class)->assertSee($project->name)->assertSee('SV');
    }

    public function test_operation_status_lists_only_real_problems(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        $this->actingAs($this->admin());

        // técnico de projeto ativo que nunca sincronizou
        Livewire::test(OperationStatus::class)->assertSee('1 ponto a acompanhar')->assertSee('Conflitos por resolver');

        $carlos->forceFill(['last_seen_at' => now()])->save();
        $this->pushRecords([$this->recordPayload($project, ['status' => 'draft'])], $carlos);
        $this->actingAs($this->admin());
        Livewire::test(OperationStatus::class)->assertSee('1 ponto a acompanhar')->assertSee('filters%5Bstatus%5D%5Bvalue%5D=draft', false);

        Record::query()->update(['status' => 'complete']);
        Livewire::test(OperationStatus::class)->assertSee('Tudo em dia');
    }

    public function test_records_list_shows_one_state_with_conflict_first(): void
    {
        $carlos = $this->technician(['name' => 'Carlos Neto']);
        $project = $this->saoVicente([$carlos]);
        $this->pushRecords([$this->recordPayload($project), $this->recordPayload($project, ['status' => 'draft'])], $carlos);
        Record::query()->where('status', 'complete')->update(['has_conflict' => true]);

        $this->actingAs($this->admin());

        Livewire::test(ListRecords::class)
            ->assertOk()
            ->assertSee('Dados de campo')
            ->assertSee('Conflito')
            ->assertSee('Rascunho')
            ->assertSee('CN'); // iniciais do técnico
    }

    public function test_projects_are_cards_and_still_searchable(): void
    {
        $this->saoVicente();
        $this->actingAs($this->admin());

        Livewire::test(ListProjects::class)
            ->assertOk()
            ->assertSee('Ver projeto')
            ->searchTable('Contentores')
            ->assertCountTableRecords(1)
            ->searchTable('Inexistente')
            ->assertCountTableRecords(0);
    }
}
