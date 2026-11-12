<?php

namespace Tests\Feature;

use App\Enums\FormKind;
use App\Exceptions\ProjectRuleException;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\FormFieldsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\TrackFormFieldsRelationManager;
use App\Models\Project;
use App\Services\Projects\ProjectManager;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

/** "Copiar de outro projeto": substituir as perguntas de um formulário pelas de outro projeto. */
class ReplaceFormTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function manager(): ProjectManager
    {
        return app(ProjectManager::class);
    }

    private function field(Project $p, string $key, string $type = 'text', array $attrs = [], FormKind $kind = FormKind::Record)
    {
        return $p->formFieldsOf($kind)->create($attrs + [
            'form' => $kind, 'section_key' => 's', 'section_label' => 'Secção', 'field_key' => $key,
            'label' => ucfirst(str_replace('_', ' ', $key)), 'type' => $type, 'required' => false,
            'order' => ($p->formFieldsOf($kind)->max('order') ?? 0) + 10,
        ]);
    }

    public function test_draft_project_gets_an_exact_copy(): void
    {
        $ana = $this->admin();
        $source = $this->manager()->create(['name' => 'Origem', 'code_prefix' => 'OR'], $ana, 'contentores');
        $target = $this->manager()->create(['name' => 'Destino', 'code_prefix' => 'DE'], $ana, 'blank');
        $this->field($target, 'antiga');

        $stats = $this->manager()->replaceFormFrom($target, $source, $ana);

        $this->assertSame(1, $stats['deleted']);
        $this->assertSame(
            $source->formFields()->pluck('field_key')->all(),
            $target->formFields()->pluck('field_key')->all(),
        );
        $this->assertSame(
            $source->formFields()->pluck('conditional_logic')->all(),
            $target->formFields()->pluck('conditional_logic')->all(),
        );
        $this->assertSame(0, $target->trackFormFields()->count()); // o outro formulário não muda
    }

    public function test_active_project_keeps_published_questions_and_answers_readable(): void
    {
        $ana = $this->admin();
        $target = $this->manager()->create(['name' => 'Destino', 'code_prefix' => 'DE'], $ana, 'blank');
        $this->field($target, 'tipo', 'single_select', ['options' => [['value' => 'a', 'label' => 'A'], ['value' => 'b', 'label' => 'B']]]);
        $this->field($target, 'contagem', 'counter');
        $this->field($target, 'so_aqui', 'text');
        $this->manager()->activate($target, $ana);
        $this->manager()->unlockForm($target->refresh(), $ana);
        $this->field($target, 'rascunho_novo', 'text'); // ainda não publicada

        $source = $this->manager()->create(['name' => 'Origem', 'code_prefix' => 'OR'], $ana, 'blank');
        $this->field($source, 'tipo', 'single_select', ['options' => [['value' => 'a', 'label' => 'A'], ['value' => 'c', 'label' => 'C']]]);
        $this->field($source, 'contagem', 'text'); // mesma chave, outro tipo
        $this->field($source, 'depende', 'text', ['conditional_logic' => ['all' => [['field' => 'contagem', 'op' => 'filled']]]]);

        $stats = $this->manager()->replaceFormFrom($target->refresh(), $source, $ana);
        $this->assertSame(['copied' => 2, 'updated' => 1, 'deactivated' => 2, 'deleted' => 1], $stats);

        $fields = $target->formFields()->get()->keyBy('field_key');
        // "tipo": atualizada; a opção publicada "b" fica oculta em vez de desaparecer
        $this->assertSame(['a', 'c', 'b'], array_column($fields['tipo']->options, 'value'));
        $this->assertTrue($fields['tipo']->options[2]['hidden']);
        // "contagem" publicada como contador fica (desativada); a copiada, de texto, recebe chave nova
        $this->assertFalse($fields['contagem']->active);
        $this->assertSame('text', $fields['contagem_2']->type->value);
        $this->assertSame('contagem_2', $fields['depende']->conditional_logic['all'][0]['field']);
        $this->assertFalse($fields['so_aqui']->active);
        $this->assertArrayNotHasKey('rascunho_novo', $fields->all());

        // só chega à app depois de publicar, e passa as regras de publicação
        $this->manager()->publishNewVersion($target, $ana, 'Copiado do projeto Origem');
        $this->assertSame(['tipo', 'contagem_2', 'depende'], array_keys($target->refresh()->currentFormVersion->fields()));
    }

    public function test_locked_form_cannot_be_replaced(): void
    {
        $ana = $this->admin();
        $rui = $this->admin();
        $source = $this->manager()->create(['name' => 'Origem', 'code_prefix' => 'OR'], $ana, 'contentores');
        $target = $this->manager()->create(['name' => 'Destino', 'code_prefix' => 'DE'], $ana, 'contentores');
        $this->manager()->activate($target, $ana);

        $this->expectException(ProjectRuleException::class);
        $this->manager()->replaceFormFrom($target->refresh(), $source, $ana); // bloqueado
    }

    public function test_panel_action_replaces_the_track_form_only(): void
    {
        $this->actingAs($ana = $this->admin());
        $source = $this->manager()->create(['name' => 'Origem', 'code_prefix' => 'OR'], $ana, 'contentores', trackFormSource: 'circuito');
        $target = $this->manager()->create(['name' => 'Destino', 'code_prefix' => 'DE'], $ana, 'contentores');
        $records = $target->formFields()->count();

        Livewire::test(TrackFormFieldsRelationManager::class, ['ownerRecord' => $target, 'pageClass' => ViewProject::class])
            ->assertActionVisible(TestAction::make('replaceFrom')->table())
            ->callAction(TestAction::make('replaceFrom')->table(), ['source' => $source->id])
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertSame(['viatura', 'circuito', 'equipa', 'observacoes'], $target->trackFormFields()->pluck('field_key')->all());
        $this->assertSame($records, $target->formFields()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'form.replaced']);

        // bloqueado: o botão não aparece
        $this->manager()->activate($target, $ana);
        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $target->refresh(), 'pageClass' => ViewProject::class])
            ->assertActionHidden(TestAction::make('replaceFrom')->table());
    }
}
