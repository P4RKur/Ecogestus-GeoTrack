<?php

namespace App\Services\Projects;

use App\Enums\FieldType;
use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Exceptions\ProjectRuleException;
use App\Models\Project;
use App\Models\ProjectFormField;
use App\Models\ProjectFormVersion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Forms\FormPublisher;
use App\Services\Forms\FormTemplates;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Ciclo de vida dos projetos e regras do formulário (docs/FORMULARIOS.md):
 * rascunho → ativo (formulário v1 publicado e bloqueado) → em pausa / concluído → arquivado.
 * Depois de ativo, só o responsável (owner) pode desbloquear e publicar nova versão, com motivo.
 */
class ProjectManager
{
    public function __construct(private FormPublisher $publisher) {}

    // ------------------------------------------------------------------ criação

    /**
     * @param  string  $formSource  chave de FormTemplates, ou 'copy'
     * @param  int[]  $technicianIds
     */
    public function create(array $data, User $by, string $formSource = 'blank', ?Project $copyFrom = null, array $technicianIds = []): Project
    {
        return DB::transaction(function () use ($data, $by, $formSource, $copyFrom, $technicianIds) {
            $project = Project::create($data + [
                'status' => ProjectStatus::Draft,
                'settings' => Project::DEFAULT_SETTINGS,
            ]);
            $project->forceFill(['created_by' => $by->id, 'owner_id' => $by->id])->save();

            $fields = $formSource === 'copy' && $copyFrom
                ? $this->fieldsOf($copyFrom)
                : FormTemplates::fields($formSource);
            $project->formFields()->createMany($fields);

            $project->members()->attach(
                collect($technicianIds)->mapWithKeys(fn ($id) => [$id => ['role' => ProjectRole::Technician->value]])->all()
            );

            AuditLogger::log('project.created', $project, changes: ['form_source' => $formSource], user: $by);

            return $project;
        });
    }

    public function duplicate(Project $source, User $by): Project
    {
        $copy = $this->create([
            'name' => $source->name.' (cópia)',
            'description' => $source->description,
            'client' => $source->client,
            'country' => $source->country,
            'municipality' => $source->municipality,
            'location' => $source->location,
            'code_prefix' => $source->code_prefix,
        ], $by, 'copy', $source);

        $copy->forceFill(['settings' => $source->settings, 'duplicated_from_id' => $source->id])->save();
        AuditLogger::log('project.duplicated', $copy, changes: ['from' => $source->uuid], user: $by);

        return $copy;
    }

    /** Campos de um projeto prontos para recriar noutro (sem ids). */
    private function fieldsOf(Project $project): array
    {
        return $project->formFields()->get()->map(fn (ProjectFormField $f) => [
            'section_key' => $f->section_key,
            'section_label' => $f->section_label,
            'field_key' => $f->field_key,
            'label' => $f->label,
            'type' => $f->type->value,
            'required' => $f->required,
            'options' => $f->options,
            'config' => $f->config,
            'conditional_logic' => $f->conditional_logic,
            'help_text' => $f->help_text,
            'order' => $f->order,
            'active' => $f->active,
        ])->all();
    }

    // ------------------------------------------------------------------ estado

    public function activate(Project $project, User $by): void
    {
        if ($project->status !== ProjectStatus::Draft && $project->status !== ProjectStatus::Paused) {
            throw new ProjectRuleException('Só é possível ativar projetos em rascunho ou em pausa.');
        }

        if (! $project->formFields()->where('active', true)->exists()) {
            throw new ProjectRuleException('Defina pelo menos uma pergunta no formulário antes de ativar.');
        }

        DB::transaction(function () use ($project, $by) {
            $first = $project->current_form_version_id === null;
            if ($first) {
                $version = $this->publisher->publish($project, $by);
                unset($this->publishedKeys[$project->id]);
                AuditLogger::log('form.version_published', $project, changes: ['version' => $version->version], user: $by);
            }
            $project->forceFill(['status' => ProjectStatus::Active])->save();
            AuditLogger::log('project.activated', $project, user: $by);
        });
    }

    public function changeStatus(Project $project, ProjectStatus $status, User $by): void
    {
        if ($status === ProjectStatus::Active) {
            $this->activate($project, $by);

            return;
        }
        if ($status === ProjectStatus::Draft) {
            throw new ProjectRuleException('Um projeto ativado não pode voltar a rascunho.');
        }

        $project->forceFill(['status' => $status, 'form_unlocked_at' => null])->save();
        AuditLogger::log('project.status_changed', $project, changes: ['status' => $status->value], user: $by);
    }

    public function archive(Project $project, User $by): void
    {
        $project->forceFill(['archived_at' => now(), 'form_unlocked_at' => null])->save();
        AuditLogger::log('project.archived', $project, user: $by);
    }

    public function unarchive(Project $project, User $by): void
    {
        $project->forceFill(['archived_at' => null])->save();
        AuditLogger::log('project.unarchived', $project, user: $by);
    }

    public function transferOwnership(Project $project, User $newOwner, User $by): void
    {
        if (! $newOwner->isAdmin()) {
            throw new ProjectRuleException('O novo responsável tem de ser administrador.');
        }

        $from = $project->owner_id;
        $project->forceFill(['owner_id' => $newOwner->id])->save();
        AuditLogger::log('project.owner_transferred', $project, changes: ['from' => $from, 'to' => $newOwner->id], user: $by);
    }

    // ------------------------------------------------------------------ formulário

    public function isOwner(Project $project, User $user): bool
    {
        return $project->owner_id === $user->id;
    }

    /** Pode editar as perguntas agora? */
    public function canEditForm(Project $project, User $user): bool
    {
        if (! $user->isAdmin() || $project->isArchived()) {
            return false;
        }

        return $project->status === ProjectStatus::Draft
            || ($project->form_unlocked_at !== null && $this->isOwner($project, $user));
    }

    public function formLockReason(Project $project, User $user): ?string
    {
        if ($this->canEditForm($project, $user)) {
            return null;
        }
        if ($project->isArchived() || $project->status === ProjectStatus::Completed) {
            return 'Projeto concluído ou arquivado: o formulário não pode ser alterado.';
        }
        if (! $this->isOwner($project, $user)) {
            return 'Formulário bloqueado. Só o responsável pelo projeto ('.($project->owner?->name ?? '—').') pode abrir uma exceção.';
        }

        return 'Formulário bloqueado. Use "Desbloquear formulário" para publicar uma nova versão.';
    }

    public function canUnlockForm(Project $project, User $user): bool
    {
        return $this->isOwner($project, $user)
            && $project->form_unlocked_at === null
            && in_array($project->status, [ProjectStatus::Active, ProjectStatus::Paused], true)
            && ! $project->isArchived();
    }

    public function unlockForm(Project $project, User $by): void
    {
        if (! $this->canUnlockForm($project, $by)) {
            throw new ProjectRuleException('Só o responsável pelo projeto pode desbloquear o formulário de um projeto ativo.');
        }

        $project->forceFill(['form_unlocked_at' => now()])->save();
        AuditLogger::log('form.unlocked', $project, user: $by);
    }

    /** Publica as alterações como nova versão e volta a bloquear. */
    public function publishNewVersion(Project $project, User $by, string $reason): void
    {
        if ($project->form_unlocked_at === null || ! $this->isOwner($project, $by)) {
            throw new ProjectRuleException('O formulário não está desbloqueado para publicação.');
        }
        if (trim($reason) === '') {
            throw new ProjectRuleException('Indique o motivo da alteração.');
        }

        DB::transaction(function () use ($project, $by, $reason) {
            $before = $project->currentFormVersion?->fields() ?? [];
            $version = $this->publisher->publish($project, $by);
            unset($this->publishedKeys[$project->id]);
            $after = $version->fields();

            $project->forceFill(['form_unlocked_at' => null])->save();

            AuditLogger::log('form.version_published', $project, changes: [
                'version' => $version->version,
                'reason' => $reason,
                'added' => array_values(array_diff(array_keys($after), array_keys($before))),
                'removed' => array_values(array_diff(array_keys($before), array_keys($after))),
                'changed' => array_values(array_filter(
                    array_keys(array_intersect_key($after, $before)),
                    fn ($k) => json_encode($after[$k]) !== json_encode($before[$k]),
                )),
            ], user: $by);
        });
    }

    /** A pergunta já foi publicada (pode ter respostas)? Então o tipo e a chave ficam fixos. */
    public function isFieldPublished(ProjectFormField $field): bool
    {
        return in_array($field->field_key, $this->publishedKeys($field->project_id), true);
    }

    /** @var array<int, list<string>> chaves publicadas por projeto (cache do pedido: o editor pergunta por cada linha) */
    private array $publishedKeys = [];

    /** @return list<string> */
    private function publishedKeys(int $projectId): array
    {
        return $this->publishedKeys[$projectId] ??= ProjectFormVersion::where('project_id', $projectId)->get()
            ->flatMap(fn (ProjectFormVersion $v) => array_keys($v->fields()))
            ->unique()->values()->all();
    }

    /** Aplica as regras de "alterações permitidas depois de ativar" (FORMULARIOS.md §2). */
    public function assertFieldUpdateAllowed(ProjectFormField $field, array $attrs): void
    {
        if (! $this->isFieldPublished($field)) {
            return;
        }

        $type = $attrs['type'] ?? $field->type;
        $newType = $type instanceof FieldType ? $type->value : $type;
        if ($newType !== $field->type->value) {
            throw new ProjectRuleException('Esta pergunta já foi publicada: o tipo não pode mudar. Crie uma pergunta nova.');
        }
        if (($attrs['field_key'] ?? $field->field_key) !== $field->field_key) {
            throw new ProjectRuleException('Esta pergunta já foi publicada: a chave interna não pode mudar.');
        }

        $old = array_map('strval', array_column($field->options ?? [], 'value'));
        $new = array_map('strval', array_column($attrs['options'] ?? $field->options ?? [], 'value'));
        if ($missing = array_diff($old, $new)) {
            throw new ProjectRuleException('Opções já publicadas não podem ser apagadas (podem ser ocultadas): '.implode(', ', $missing).'.');
        }
    }

    public function assertFieldDeletable(ProjectFormField $field): void
    {
        if ($this->isFieldPublished($field)) {
            throw new ProjectRuleException('Esta pergunta já foi publicada e pode ter respostas: desative-a em vez de a apagar.');
        }
    }

    /** Chave interna a partir do texto da pergunta, única no projeto. */
    public function makeFieldKey(Project $project, string $label): string
    {
        $base = Str::of(Str::ascii($label))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(48, '')->value() ?: 'pergunta';
        $key = $base;
        $i = 2;
        while ($project->formFields()->where('field_key', $key)->exists()) {
            $key = "{$base}_{$i}";
            $i++;
        }

        return $key;
    }
}
