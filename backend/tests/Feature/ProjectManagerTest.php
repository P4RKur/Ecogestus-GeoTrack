<?php

namespace Tests\Feature;

use App\Enums\FieldType;
use App\Enums\ProjectStatus;
use App\Exceptions\ProjectRuleException;
use App\Models\AuditLog;
use App\Services\Projects\ProjectManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsProjects;
use Tests\TestCase;

class ProjectManagerTest extends TestCase
{
    use BuildsProjects, RefreshDatabase;

    private function manager(): ProjectManager
    {
        return app(ProjectManager::class);
    }

    private function draft($owner, string $source = 'contentores')
    {
        return $this->manager()->create(['name' => 'Faro — HORECA 2026', 'code_prefix' => 'FA'], $owner, $source);
    }

    public function test_create_from_template_starts_as_draft_owned_by_creator(): void
    {
        $ana = $this->admin();
        $joao = $this->technician();

        $p = $this->manager()->create(['name' => 'Faro', 'code_prefix' => 'FA'], $ana, 'contentores', technicianIds: [$joao->id]);

        $this->assertSame(ProjectStatus::Draft, $p->status);
        $this->assertSame($ana->id, $p->owner_id);
        $this->assertSame($ana->id, $p->created_by);
        $this->assertGreaterThan(10, $p->formFields()->count());
        $this->assertTrue($p->members()->whereKey($joao->id)->exists());
        $this->assertNull($p->current_form_version_id);
    }

    public function test_activation_publishes_v1_and_locks_the_form(): void
    {
        $ana = $this->admin();
        $p = $this->draft($ana);
        $this->assertTrue($this->manager()->canEditForm($p, $ana));

        $this->manager()->activate($p, $ana);
        $p->refresh();

        $this->assertSame(ProjectStatus::Active, $p->status);
        $this->assertSame(1, $p->currentFormVersion->version);
        $this->assertFalse($this->manager()->canEditForm($p, $ana));
    }

    public function test_cannot_activate_without_questions(): void
    {
        $ana = $this->admin();
        $p = $this->draft($ana, 'blank');

        $this->expectException(ProjectRuleException::class);
        $this->manager()->activate($p, $ana);
    }

    public function test_only_owner_can_unlock_and_publish_with_reason(): void
    {
        [$ana, $rui] = [$this->admin(), $this->admin()];
        $p = $this->draft($ana);
        $this->manager()->activate($p, $ana);

        $this->assertFalse($this->manager()->canUnlockForm($p->fresh(), $rui));
        try {
            $this->manager()->unlockForm($p->fresh(), $rui);
            $this->fail('Outro administrador não pode desbloquear.');
        } catch (ProjectRuleException) {
        }

        $this->manager()->unlockForm($p->fresh(), $ana);
        $p->refresh();
        $this->assertTrue($this->manager()->canEditForm($p, $ana));
        $this->assertFalse($this->manager()->canEditForm($p, $rui));

        $p->formFields()->create([
            'section_key' => 'extra', 'section_label' => 'Extra', 'field_key' => 'numero_serie',
            'label' => 'Número de série', 'type' => 'text', 'order' => 999,
        ]);

        try {
            $this->manager()->publishNewVersion($p, $ana, '  ');
            $this->fail('Motivo é obrigatório.');
        } catch (ProjectRuleException) {
        }

        $this->manager()->publishNewVersion($p, $ana, 'Faltava o número de série');
        $p->refresh();

        $this->assertSame(2, $p->currentFormVersion->version);
        $this->assertNull($p->form_unlocked_at);
        $log = AuditLog::where('action', 'form.version_published')->latest('id')->first();
        $this->assertSame('Faltava o número de série', $log->changes['reason']);
        $this->assertSame(['numero_serie'], $log->changes['added']);
    }

    public function test_published_fields_keep_type_key_and_options(): void
    {
        $ana = $this->admin();
        $p = $this->draft($ana);
        $this->manager()->activate($p, $ana);
        $field = $p->formFields()->where('field_key', 'contentor_estado')->firstOrFail();

        foreach ([
            ['type' => FieldType::Text],
            ['field_key' => 'estado'],
            ['options' => [['value' => 'bom', 'label' => 'Bom']]],
        ] as $attrs) {
            try {
                $this->manager()->assertFieldUpdateAllowed($field, $attrs);
                $this->fail('Alteração devia ser recusada: '.json_encode($attrs));
            } catch (ProjectRuleException) {
            }
        }

        // Permitido: mudar texto, acrescentar opção, ocultar opção
        $options = $field->options;
        $options[0]['hidden'] = true;
        $options[] = ['value' => 'novo', 'label' => 'Novo'];
        $this->manager()->assertFieldUpdateAllowed($field, ['label' => 'Estado do contentor', 'options' => $options]);

        $this->expectException(ProjectRuleException::class);
        $this->manager()->assertFieldDeletable($field);
    }

    public function test_ownership_transfer_requires_admin_and_is_audited(): void
    {
        [$ana, $rui] = [$this->admin(), $this->admin()];
        $p = $this->draft($ana);

        $this->manager()->transferOwnership($p, $rui, $ana);
        $this->assertSame($rui->id, $p->fresh()->owner_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'project.owner_transferred']);

        $this->expectException(ProjectRuleException::class);
        $this->manager()->transferOwnership($p, $this->technician(), $ana);
    }

    public function test_duplicate_copies_form_but_not_records(): void
    {
        $ana = $this->admin();
        $carlos = $this->technician();
        $source = $this->saoVicente([$carlos]);
        \Laravel\Sanctum\Sanctum::actingAs($carlos);
        $this->postJson('/api/v1/sync/push', ['records' => [$this->recordPayload($source)]])->assertOk();

        $copy = $this->manager()->duplicate($source, $ana);

        $this->assertSame(ProjectStatus::Draft, $copy->status);
        $this->assertSame($source->formFields()->count(), $copy->formFields()->count());
        $this->assertSame(0, $copy->records()->count());
        $this->assertSame($source->id, $copy->duplicated_from_id);
    }

    public function test_field_keys_are_generated_unique(): void
    {
        $ana = $this->admin();
        $p = $this->draft($ana);

        $this->assertSame('observacoes_2', $this->manager()->makeFieldKey($p, 'Observações'));
        $this->assertSame('numero_de_serie', $this->manager()->makeFieldKey($p, 'Número de série'));
    }
}
