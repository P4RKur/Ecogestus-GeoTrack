<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\RecordsRelationManager;
use App\Filament\Resources\Records\Pages\ListRecords;
use App\Filament\Support\AnswersFilter;
use App\Models\Project;
use App\Models\Record;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class AnswersFilterTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private Project $sv;

    /** @var array<string, Record> */
    private array $r = [];

    protected function setUp(): void
    {
        parent::setUp();
        $carlos = $this->technician();
        $this->sv = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);

        $make = fn (string $name, array $data) => $this->postJson('/api/v1/sync/push', ['records' => [
            $this->recordPayload($this->sv, ['form_data' => $data]),
        ]])->assertOk()->json('results.0.uuid');

        $ids = [
            'bar' => $make('bar', ['tipo_local' => 'horeca', 'horeca_tipo_atividade' => 'bar', 'horeca_nome' => 'Bar Central',
                'contentor_estado' => 'danificado', 'contentor_numero' => 3, 'vidro_dificuldades' => ['espaco']]),
            'rest' => $make('rest', ['tipo_local' => 'horeca', 'horeca_tipo_atividade' => 'restaurante', 'horeca_nome' => 'Restaurante Mar',
                'contentor_estado' => 'bom', 'contentor_numero' => 1, 'vidro_dificuldades' => ['frequencia', 'distancia']]),
            'rua' => $make('rua', ['tipo_local' => 'via_publica', 'contentor_estado' => 'danificado']),
        ];
        foreach ($ids as $k => $uuid) {
            $this->r[$k] = Record::where('uuid', $uuid)->firstOrFail();
        }

        $this->actingAs($this->admin());
    }

    private function filtered(array ...$conditions)
    {
        return Livewire::test(ListRecords::class)
            ->filterTable('project', $this->sv->id)
            ->filterTable('answers', ['conditions' => $conditions]);
    }

    public function test_filter_only_appears_with_a_project_and_lists_its_questions(): void
    {
        $this->saoVicente([], ['name' => 'Outro']);
        $page = Livewire::test(ListRecords::class)->assertDontSee('Filtrar por resposta');
        $this->assertSame([], AnswersFilter::catalog(null, $page->instance()));

        // basta escolher o projeto no formulário dos filtros (ainda sem aplicar; no browser o campo é "live")
        $page->set('tableDeferredFilters.project.value', (string) $this->sv->id)->call('$refresh')->assertSee('Filtrar por resposta');

        $catalog = AnswersFilter::catalog(null, $page->instance());
        $this->assertArrayHasKey('tipo_local', $catalog);
        $this->assertStringNotContainsString('Outro', implode(' ', array_column($catalog, 'label'))); // só deste projeto

        // condições sem projeto aplicado são ignoradas (não escondem registos)
        Livewire::test(ListRecords::class)
            ->set('tableFilters.answers', ['conditions' => [['field' => 'tipo_local', 'op' => 'is', 'values' => ['horeca']]]])
            ->assertCanSeeTableRecords(array_values($this->r));
    }

    public function test_single_choice_is_and_is_not(): void
    {
        $this->filtered(['field' => 'tipo_local', 'op' => 'is', 'values' => ['horeca']])
            ->assertCanSeeTableRecords([$this->r['bar'], $this->r['rest']])
            ->assertCanNotSeeTableRecords([$this->r['rua']]);

        $this->filtered(['field' => 'tipo_local', 'op' => 'is_not', 'values' => ['horeca']])
            ->assertCanSeeTableRecords([$this->r['rua']])
            ->assertCanNotSeeTableRecords([$this->r['bar'], $this->r['rest']]);
    }

    public function test_conditions_are_combined_with_and(): void
    {
        $this->filtered(
            ['field' => 'tipo_local', 'op' => 'is', 'values' => ['horeca']],
            ['field' => 'contentor_estado', 'op' => 'is', 'values' => ['danificado']],
        )
            ->assertCanSeeTableRecords([$this->r['bar']])
            ->assertCanNotSeeTableRecords([$this->r['rest'], $this->r['rua']]);
    }

    public function test_multi_select_matches_any_chosen_value(): void
    {
        $this->filtered(['field' => 'vidro_dificuldades', 'op' => 'is', 'values' => ['distancia', 'espaco']])
            ->assertCanSeeTableRecords([$this->r['bar'], $this->r['rest']])
            ->assertCanNotSeeTableRecords([$this->r['rua']]);
    }

    public function test_numbers_text_and_answered(): void
    {
        $this->filtered(['field' => 'contentor_numero', 'op' => 'gte', 'text' => '2'])
            ->assertCanSeeTableRecords([$this->r['bar']])
            ->assertCanNotSeeTableRecords([$this->r['rest'], $this->r['rua']]);

        $this->filtered(['field' => 'horeca_nome', 'op' => 'contains', 'text' => 'mar'])
            ->assertCanSeeTableRecords([$this->r['rest']])
            ->assertCanNotSeeTableRecords([$this->r['bar']]);

        $this->filtered(['field' => 'horeca_nome', 'op' => 'empty'])
            ->assertCanSeeTableRecords([$this->r['rua']])
            ->assertCanNotSeeTableRecords([$this->r['bar'], $this->r['rest']]);
    }

    public function test_boolean_answers(): void
    {
        $this->filtered(['field' => 'separa_vidro', 'op' => 'is', 'values' => ['false']])
            ->assertCanSeeTableRecords(array_values($this->r));

        $this->filtered(['field' => 'separa_vidro', 'op' => 'is', 'values' => ['true']])
            ->assertCountTableRecords(0);
    }

    public function test_filter_works_in_project_records_tab(): void
    {
        Livewire::test(RecordsRelationManager::class, ['ownerRecord' => $this->sv, 'pageClass' => ViewProject::class])
            ->filterTable('answers', ['conditions' => [['field' => 'contentor_estado', 'op' => 'is', 'values' => ['bom']]]])
            ->assertCanSeeTableRecords([$this->r['rest']])
            ->assertCanNotSeeTableRecords([$this->r['bar'], $this->r['rua']]);
    }

    public function test_invalid_field_key_is_ignored_safely(): void
    {
        $this->filtered(['field' => "x'); drop table records; --", 'op' => 'filled'])
            ->assertCanSeeTableRecords(array_values($this->r));
        $this->assertSame(3, Record::count());
    }
}
