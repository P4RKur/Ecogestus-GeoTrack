<?php

namespace Tests\Feature\Admin;

use App\Enums\FieldType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ProjectMap;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Pages\ViewProject;
use App\Filament\Resources\Projects\RelationManagers\FormFieldsRelationManager;
use App\Filament\Resources\Projects\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Records\Pages\ListRecords;
use App\Filament\Resources\Records\Pages\ViewRecord;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Project;
use App\Models\Record;
use App\Services\Forms\FormDataValidator;
use App\Services\Projects\ProjectManager;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = $this->admin();
        $this->actingAs($this->admin);
    }

    public function test_technicians_cannot_open_the_panel(): void
    {
        $this->actingAs($this->technician())->get('/admin')->assertForbidden();
    }

    public function test_main_pages_render(): void
    {
        $project = $this->saoVicente([$this->technician()]);

        Livewire::test(Dashboard::class)->assertOk();
        Livewire::test(ListProjects::class)->assertOk()->assertSee($project->name);
        Livewire::test(ViewProject::class, ['record' => $project->getRouteKey()])->assertOk()->assertSee('Bloqueado');
        Livewire::test(ListRecords::class)->assertOk();
        Livewire::test(ManageUsers::class)->assertOk();
        Livewire::test(ProjectMap::class)->assertOk();
    }

    public function test_wizard_creates_draft_project_from_template_with_team(): void
    {
        $joao = $this->technician();

        Livewire::test(CreateProject::class)
            ->fillForm([
                'name' => 'Faro — HORECA 2026',
                'code_prefix' => 'fa',
                'location' => 'Faro, Portugal',
                'form_source' => 'contentores',
                'technician_ids' => [$joao->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $p = Project::where('name', 'Faro — HORECA 2026')->firstOrFail();
        $this->assertSame('FA', $p->code_prefix);
        $this->assertSame(ProjectStatus::Draft, $p->status);
        $this->assertSame($this->admin->id, $p->owner_id);
        $this->assertGreaterThan(10, $p->formFields()->count());
        $this->assertTrue($p->members()->whereKey($joao->id)->exists());
    }

    public function test_editor_condition_on_a_counter_compares_numbers(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $rm = fn () => Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'N.º de contentores de vidro', 'type' => FieldType::Counter->value,
            'section_label' => 'Ponto', 'required' => true,
        ])->assertHasNoFormErrors();

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Volume dos contentores de vidro', 'type' => FieldType::SingleSelect->value,
            'section_label' => 'Ponto', 'required' => true,
            'options' => [['label' => '120 L', 'value' => ''], ['label' => '240 L', 'value' => '']],
            'show_if_field' => 'n_o_de_contentores_de_vidro', 'show_if_op' => 'gt', 'show_if_number' => '0',
        ])->assertHasNoFormErrors();

        $volume = $p->formFields()->where('field_key', 'volume_dos_contentores_de_vidro')->firstOrFail();
        $this->assertEquals(['all' => [['field' => 'n_o_de_contentores_de_vidro', 'op' => 'gt', 'value' => 0]]], $volume->conditional_logic);
        $this->assertSame(0, $volume->conditional_logic['all'][0]['value']); // número, não texto

        // ao reabrir, o editor mostra a mesma condição
        $rm()->mountTableAction('edit', $volume)
            ->assertTableActionDataSet(['show_if_field' => 'n_o_de_contentores_de_vidro', 'show_if_op' => 'gt', 'show_if_number' => 0]);

        // e a condição funciona: escondida com 0 contentores, visível com 1
        app(ProjectManager::class)->activate($p->fresh(), $this->admin);
        $form = $p->fresh()->currentFormVersion;
        $validator = app(FormDataValidator::class);
        $sem = $validator->validate($form, ['n_o_de_contentores_de_vidro' => 0]);
        $this->assertArrayNotHasKey('volume_dos_contentores_de_vidro', $sem['errors']);
        $com = $validator->validate($form, ['n_o_de_contentores_de_vidro' => 1]);
        $this->assertArrayHasKey('volume_dos_contentores_de_vidro', $com['errors']);
    }

    public function test_editor_custom_default_only_for_required_questions(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $rm = fn () => Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);
        $opts = [['label' => '120 L', 'value' => ''], ['label' => '800 L', 'value' => '']];

        // obrigatória: a opção escolhida (por texto) é gravada pelo seu valor interno
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Volume', 'type' => FieldType::SingleSelect->value, 'section_label' => 'Ponto',
            'required' => true, 'options' => $opts, 'default_choice' => '800 L',
        ])->assertHasNoFormErrors();
        $volume = $p->formFields()->where('field_key', 'volume')->firstOrFail();
        $this->assertSame('800_l', $volume->config['default']);

        // ao reabrir, o editor mostra a opção pelo texto
        $rm()->mountTableAction('edit', $volume)->assertTableActionDataSet(['default_choice' => '800 L']);

        // opcional: o valor por omissão é ignorado
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Notas', 'type' => FieldType::Text->value, 'section_label' => 'Ponto',
            'required' => false, 'default_text' => 'Sem notas',
        ])->assertHasNoFormErrors();
        $this->assertNull($p->formFields()->where('field_key', 'notas')->first()->config['default'] ?? null);

        // contador: número dentro do intervalo; fora do intervalo é recusado
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Contentores', 'type' => FieldType::Counter->value, 'section_label' => 'Ponto',
            'required' => true, 'config' => ['min' => 0, 'max' => 10], 'default_number' => '12',
        ])->assertHasFormErrors(['default_number']);
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Contentores', 'type' => FieldType::Counter->value, 'section_label' => 'Ponto',
            'required' => true, 'config' => ['min' => 0, 'max' => 10], 'default_number' => '1',
        ])->assertHasNoFormErrors();
        $counter = $p->formFields()->where('field_key', 'contentores')->firstOrFail();
        $this->assertSame(1, $counter->config['default']);
        $this->assertSame(10, $counter->config['max']);

        // Sim/Não e N/A num inteiro
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Acessível', 'type' => FieldType::Boolean->value, 'section_label' => 'Ponto',
            'required' => true, 'default_bool' => 'true',
        ])->assertHasNoFormErrors();
        $this->assertTrue($p->formFields()->where('field_key', 'acessivel')->first()->config['default']);

        // limpar o valor volta à regra automática
        $rm()->callAction(TestAction::make('edit')->table($volume), ['default_choice' => null])->assertHasNoFormErrors();
        $this->assertNull($volume->fresh()->config['default'] ?? null);

        // o valor segue no formulário publicado (é o que a app recebe)
        $rm()->callAction(TestAction::make('edit')->table($volume), ['default_choice' => '120 L'])->assertHasNoFormErrors();
        app(ProjectManager::class)->activate($p->fresh(), $this->admin);
        $field = collect($p->fresh()->currentFormVersion->schema['sections'])->flatMap(fn ($s) => $s['fields'])->firstWhere('key', 'volume');
        $this->assertSame('120_l', $field['config']['default']);
    }

    public function test_editor_duplicates_a_question_right_after_the_original(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $rm = fn () => Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'N.º de contentores de vidro', 'type' => FieldType::Counter->value, 'section_label' => 'Ponto', 'required' => true,
        ])->assertHasNoFormErrors();
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Volume dos contentores de vidro', 'type' => FieldType::SingleSelect->value, 'section_label' => 'Ponto',
            'required' => true, 'options' => [['label' => '120 L', 'value' => ''], ['label' => '800 L', 'value' => '']],
            'default_choice' => '800 L',
            'show_if_field' => 'n_o_de_contentores_de_vidro', 'show_if_op' => 'gt', 'show_if_number' => '0',
        ])->assertHasNoFormErrors();
        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Observações', 'type' => FieldType::Text->value, 'section_label' => 'Ponto',
        ])->assertHasNoFormErrors();

        $volume = $p->formFields()->where('field_key', 'volume_dos_contentores_de_vidro')->firstOrFail();
        $rm()->callAction(TestAction::make('duplicate')->table($volume), ['label' => 'Volume dos contentores de papel'])
            ->assertHasNoFormErrors()
            ->assertNotified('Pergunta duplicada.');

        $copy = $p->formFields()->where('field_key', 'volume_dos_contentores_de_papel')->firstOrFail();
        $this->assertSame(FieldType::SingleSelect, $copy->type);
        $this->assertTrue($copy->required);
        $this->assertEquals($volume->options, $copy->options);
        $this->assertEquals($volume->config, $copy->config);              // inclui o valor por omissão
        $this->assertEquals($volume->conditional_logic, $copy->conditional_logic);
        $this->assertSame($volume->section_key, $copy->section_key);

        // logo a seguir à original; as seguintes descem uma posição
        $this->assertSame(
            ['n_o_de_contentores_de_vidro', 'volume_dos_contentores_de_vidro', 'volume_dos_contentores_de_papel', 'observacoes'],
            $p->formFields()->getQuery()->reorder()->orderBy('order')->pluck('field_key')->all(),
        );

        // nome repetido: chave interna diferente
        $rm()->callAction(TestAction::make('duplicate')->table($volume), ['label' => 'Volume dos contentores de vidro'])->assertHasNoFormErrors();
        $this->assertTrue($p->formFields()->where('field_key', 'volume_dos_contentores_de_vidro_2')->exists());

        // formulário bloqueado (projeto ativo): a ação não aparece
        app(ProjectManager::class)->activate($p->fresh(), $this->admin);
        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->assertActionHidden(TestAction::make('duplicate')->table($volume->fresh()));
    }

    public function test_editor_moves_a_question_within_and_across_sections(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $rm = fn () => Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);
        foreach ([['A1', 'Secção A'], ['A2', 'Secção A'], ['A3', 'Secção A'], ['B1', 'Secção B'], ['B2', 'Secção B']] as [$label, $section]) {
            $rm()->callAction(TestAction::make('create')->table(), [
                'label' => $label, 'type' => FieldType::Text->value, 'section_label' => $section,
            ])->assertHasNoFormErrors();
        }
        $order = fn () => $p->formFields()->getQuery()->reorder()->orderBy('order')->get()
            ->map(fn ($f) => $f->field_key.'@'.$f->section_key)->all();
        $field = fn (string $key) => $p->formFields()->where('field_key', $key)->firstOrFail();

        // o formulário abre com a posição atual
        $rm()->mountTableAction('move', $field('a3'))->assertTableActionDataSet(['section_label' => 'Secção A', 'after' => 'a2']);

        // dentro da secção: A3 para o início
        $rm()->callAction(TestAction::make('move')->table($field('a3')), ['section_label' => 'Secção A', 'after' => '__inicio__'])
            ->assertHasNoFormErrors()->assertNotified('Pergunta movida.');
        $this->assertSame(['a3@seccao_a', 'a1@seccao_a', 'a2@seccao_a', 'b1@seccao_b', 'b2@seccao_b'], $order());

        // para outra secção, depois de B1
        $rm()->callAction(TestAction::make('move')->table($field('a1')), ['section_label' => 'Secção B', 'after' => 'b1'])->assertHasNoFormErrors();
        $this->assertSame(['a3@seccao_a', 'a2@seccao_a', 'b1@seccao_b', 'a1@seccao_b', 'b2@seccao_b'], $order());
        $this->assertSame('Secção B', $field('a1')->section_label);

        // para uma secção nova: fica no fim do formulário
        $rm()->callAction(TestAction::make('move')->table($field('a2')), ['section_label' => 'Observações', 'after' => '__inicio__'])->assertHasNoFormErrors();
        $this->assertSame(['a3@seccao_a', 'b1@seccao_b', 'a1@seccao_b', 'b2@seccao_b', 'a2@observacoes'], $order());

        // as secções publicadas seguem a nova ordem
        app(ProjectManager::class)->activate($p->fresh(), $this->admin);
        $sections = collect($p->fresh()->currentFormVersion->schema['sections']);
        $this->assertSame(['Secção A', 'Secção B', 'Observações'], $sections->pluck('label')->all());
        $this->assertSame(['b1', 'a1', 'b2'], array_column($sections[1]['fields'], 'key'));

        // formulário bloqueado: a ação não aparece
        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->assertActionHidden(TestAction::make('move')->table($field('a3')));
    }

    public function test_editor_moves_a_whole_section(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $rm = fn () => Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);
        foreach ([['Z1', 'Zona'], ['Z2', 'Zona'], ['C1', 'Contentores'], ['O1', 'Observações']] as [$label, $section]) {
            $rm()->callAction(TestAction::make('create')->table(), [
                'label' => $label, 'type' => FieldType::Text->value, 'section_label' => $section,
            ])->assertHasNoFormErrors();
        }
        $order = fn () => $p->formFields()->getQuery()->reorder()->orderBy('order')->pluck('field_key')->all();

        // "Zona" (2 perguntas) para depois de "Contentores": vai inteira e pela mesma ordem
        $rm()->callAction(TestAction::make('moveSection')->table(), ['section' => 'zona', 'after' => 'contentores'])
            ->assertHasNoFormErrors()->assertNotified('Secção movida.');
        $this->assertSame(['c1', 'z1', 'z2', 'o1'], $order());

        // "Observações" para o início
        $rm()->callAction(TestAction::make('moveSection')->table(), ['section' => 'observacoes', 'after' => '__inicio__'])->assertHasNoFormErrors();
        $this->assertSame(['o1', 'c1', 'z1', 'z2'], $order());

        // a lista do painel mostra as secções pela ordem do formulário (não alfabética)
        $rm()->assertSeeInOrder(['Observações', 'Contentores', 'Zona']);

        // e o formulário publicado também
        app(ProjectManager::class)->activate($p->fresh(), $this->admin);
        $this->assertSame(['Observações', 'Contentores', 'Zona'], collect($p->fresh()->currentFormVersion->schema['sections'])->pluck('label')->all());

        // bloqueado: o botão não aparece
        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->assertActionHidden(TestAction::make('moveSection')->table());
    }

    public function test_editor_creates_question_with_options_config_and_condition(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');

        $rm = fn () => Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Tem contentor?',
            'type' => FieldType::Boolean->value,
            'section_label' => 'Contentor',
            'required' => true,
        ])->assertHasNoFormErrors();

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Estado de conservação',
            'type' => FieldType::Rating->value,
            'section_label' => 'Contentor',
            'config' => ['max' => 5, 'low_label' => 'Mau', 'high_label' => 'Novo'],
            'show_if_field' => 'tem_contentor',
            'show_if_op' => 'is',
            'show_if_values' => ['true'],
        ])->assertHasNoFormErrors();

        $rm()->callAction(TestAction::make('create')->table(), [
            'label' => 'Capacidade',
            'type' => FieldType::SingleSelect->value,
            'section_label' => 'Contentor',
            'options' => [['label' => '120 L', 'value' => '120'], ['label' => '240 L', 'value' => '']],
        ])->assertHasNoFormErrors();

        $rating = $p->formFields()->where('field_key', 'estado_de_conservacao')->firstOrFail();
        $this->assertSame(FieldType::Rating, $rating->type);
        $this->assertSame('contentor', $rating->section_key);
        $this->assertEquals(['max' => 5, 'low_label' => 'Mau', 'high_label' => 'Novo'], $rating->config);
        $this->assertEquals(['all' => [['field' => 'tem_contentor', 'op' => 'eq', 'value' => true]]], $rating->conditional_logic);

        $cap = $p->formFields()->where('field_key', 'capacidade')->firstOrFail();
        $this->assertSame(['120', '240_l'], array_column($cap->options, 'value'));

        // ativar publica v1 com a configuração e a condição
        app(ProjectManager::class)->activate($p->fresh(), $this->admin);
        $schemaField = collect($p->fresh()->currentFormVersion->fields())->get('estado_de_conservacao');
        $this->assertSame(5, $schemaField['config']['max']);
        $this->assertTrue($schemaField['show_if']['all'][0]['value']);
    }

    public function test_editor_is_read_only_after_activation_until_owner_unlocks(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Maputo', 'code_prefix' => 'MP'], $this->admin, 'contentores');
        app(ProjectManager::class)->activate($p, $this->admin);

        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->assertActionHidden(TestAction::make('create')->table());

        app(ProjectManager::class)->unlockForm($p->fresh(), $this->admin);

        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->assertActionVisible(TestAction::make('create')->table());

        // outro administrador continua sem poder editar
        $this->actingAs($this->admin());
        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->assertActionHidden(TestAction::make('create')->table());
    }

    public function test_published_question_type_cannot_change_in_editor(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Maputo', 'code_prefix' => 'MP'], $this->admin, 'contentores');
        app(ProjectManager::class)->activate($p, $this->admin);
        app(ProjectManager::class)->unlockForm($p->fresh(), $this->admin);
        $field = $p->formFields()->where('field_key', 'contentor_estado')->firstOrFail();

        $options = $field->options;
        array_pop($options); // tentar apagar uma opção publicada

        Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p->fresh(), 'pageClass' => ViewProject::class])
            ->callAction(TestAction::make('edit')->table($field), ['options' => $options]);

        $this->assertCount(count($field->options), $field->fresh()->options);
    }

    public function test_view_project_activate_and_publish_actions(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'contentores');

        Livewire::test(ViewProject::class, ['record' => $p->getRouteKey()])->callAction('activate');
        $this->assertSame(ProjectStatus::Active, $p->fresh()->status);

        Livewire::test(ViewProject::class, ['record' => $p->getRouteKey()])->callAction('unlockForm');
        $this->assertNotNull($p->fresh()->form_unlocked_at);

        $p->formFields()->create(['section_key' => 'x', 'section_label' => 'X', 'field_key' => 'nova', 'label' => 'Nova', 'type' => 'text', 'order' => 999]);

        Livewire::test(ViewProject::class, ['record' => $p->getRouteKey()])
            ->callAction('publishVersion', ['reason' => 'Pergunta em falta']);
        $this->assertSame(2, $p->fresh()->currentFormVersion->version);
    }

    public function test_members_can_be_attached_with_role(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $maria = $this->technician();

        Livewire::test(MembersRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class])
            ->callAction(TestAction::make('attach')->table(), ['recordId' => [$maria->id], 'role' => 'manager'])
            ->assertHasNoFormErrors();

        $this->assertSame('manager', $p->members()->whereKey($maria->id)->first()->pivot->role->value);
    }

    public function test_team_with_an_admin_shows_project_roles_not_account_roles(): void
    {
        // Um administrador (perfil da conta "admin") como gestor do projeto partia a lista da equipa.
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');
        $nuno = $this->technician(['name' => 'Nuno Tomás']);
        $p->members()->attach([$this->admin->id => ['role' => 'manager'], $nuno->id => ['role' => 'technician']]);

        $rm = Livewire::test(MembersRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class])
            ->assertOk()
            ->assertSee('Nuno Tomás')
            ->assertTableColumnStateSet('project_role', ProjectRole::Manager->label(), $this->admin)
            ->assertTableColumnStateSet('project_role', ProjectRole::Technician->label(), $nuno);

        // Editar o papel lê e grava o papel no projeto; o perfil da conta não muda.
        $rm->mountTableAction('edit', $this->admin)
            ->assertTableActionDataSet(['role' => 'manager'])
            ->setTableActionData(['role' => 'viewer'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame('viewer', $p->members()->whereKey($this->admin->id)->first()->pivot->role->value);
        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
    }

    public function test_panel_accepts_not_applicable_in_number_and_text_answers(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($project)]])->assertOk();
        $record = Record::firstOrFail();

        $this->actingAs($this->admin);
        $answers = ['contentor_numero' => 'N/A', 'circuito' => 'N/A', 'separa_vidro' => 0, 'contentor_existe' => 1] + $record->form_data;
        Livewire::test(ViewRecord::class, ['record' => $record->getRouteKey()])
            ->callAction('editAnswers', ['answers' => $answers])
            ->assertHasNoFormErrors();
        $this->assertSame('N/A', $record->fresh()->form_data['contentor_numero']);
        $this->assertSame('N/A', $record->fresh()->form_data['circuito']);

        Livewire::test(ViewRecord::class, ['record' => $record->getRouteKey()])
            ->callAction('editAnswers', ['answers' => ['contentor_numero' => 'muitos'] + $answers])
            ->assertHasFormErrors(['answers.contentor_numero']);
    }

    public function test_record_view_edit_answers_and_resolve_conflict(): void
    {
        $carlos = $this->technician();
        $project = $this->saoVicente([$carlos]);
        Sanctum::actingAs($carlos);
        $payload = $this->recordPayload($project);
        $this->postJson('/api/v1/sync/push', ['records' => [$payload]])->assertOk();
        $record = Record::firstOrFail();

        $this->actingAs($this->admin);
        Livewire::test(ViewRecord::class, ['record' => $record->getRouteKey()])
            ->assertOk()
            ->assertSee('Mindelo')
            ->callAction('editAnswers', ['answers' => ['localidade' => 'São Pedro', 'separa_vidro' => 0, 'contentor_existe' => 1] + $record->form_data])
            ->assertHasNoFormErrors()
            ->assertNotified('Respostas atualizadas.');

        $record->refresh();
        $this->assertSame('São Pedro', $record->form_data['localidade']);
        $this->assertSame(2, $record->version);

        Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [
            array_replace_recursive($payload, ['base_version' => 1, 'form_data' => ['localidade' => 'Técnico']]),
        ]])->assertJsonPath('results.0.status', 'conflict');

        $this->actingAs($this->admin);
        $conflict = $record->fresh()->pendingConflicts()->firstOrFail();
        Livewire::test(ViewRecord::class, ['record' => $record->getRouteKey()])
            ->callAction('resolveConflict', ['revision_id' => $conflict->id, 'accept' => 'accept']);

        $this->assertSame('Técnico', $record->fresh()->form_data['localidade']);
        $this->assertFalse($record->fresh()->has_conflict);
    }

    public function test_portuguese_labels_for_filters_and_create_another(): void
    {
        $p = app(ProjectManager::class)->create(['name' => 'Aveiro', 'code_prefix' => 'AV'], $this->admin, 'blank');

        $rm = Livewire::test(FormFieldsRelationManager::class, ['ownerRecord' => $p, 'pageClass' => ViewProject::class]);
        $create = collect($rm->instance()->getTable()->getHeaderActions())
            ->first(fn ($a) => $a instanceof CreateAction);
        $this->assertSame('Criar e adicionar nova', $create->getCreateAnotherAction()->getLabel());

        Livewire::test(ListRecords::class)
            ->assertSee('Repor')
            ->assertDontSee('Repôr')
            ->assertDontSee('Filtrar por resposta') // só depois de escolher um projeto
            ->filterTable('project', $p->id)->call('$refresh')
            ->assertSee('Filtrar por resposta');
    }
}
