<?php

namespace App\Services\Projects;

use App\Enums\FieldType;
use App\Enums\FormKind;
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
 *
 * O projeto tem dois formulários com as mesmas regras (FormKind): o do registo (obrigatório) e o do
 * percurso (opcional). O do percurso pode ainda ser criado depois de o projeto estar ativo: enquanto
 * não tiver nenhuma versão publicada, o responsável edita-o e publica-o sem ter de o desbloquear.
 */
class ProjectManager
{
    public function __construct(private FormPublisher $publisher) {}

    // ------------------------------------------------------------------ criação

    /**
     * @param  string  $formSource  chave de FormTemplates, ou 'copy'
     * @param  int[]  $technicianIds
     * @param  string  $trackFormSource  chave de FormTemplates::trackOptions(), ou 'copy'
     */
    public function create(
        array $data,
        User $by,
        string $formSource = 'blank',
        ?Project $copyFrom = null,
        array $technicianIds = [],
        string $trackFormSource = 'none',
        ?Project $trackCopyFrom = null,
    ): Project {
        return DB::transaction(function () use ($data, $by, $formSource, $copyFrom, $technicianIds, $trackFormSource, $trackCopyFrom) {
            $project = Project::create($data + [
                'status' => ProjectStatus::Draft,
                'settings' => Project::DEFAULT_SETTINGS,
            ]);
            $project->forceFill(['created_by' => $by->id, 'owner_id' => $by->id])->save();

            $fields = $formSource === 'copy' && $copyFrom
                ? $this->fieldsOf($copyFrom, FormKind::Record)
                : FormTemplates::fields($formSource);
            $project->formFields()->createMany(array_map(fn ($f) => ['form' => FormKind::Record] + $f, $fields));

            $trackFields = $trackFormSource === 'copy' && $trackCopyFrom
                ? $this->fieldsOf($trackCopyFrom, FormKind::Track)
                : FormTemplates::trackFields($trackFormSource);
            $project->trackFormFields()->createMany(array_map(fn ($f) => ['form' => FormKind::Track] + $f, $trackFields));

            $project->members()->attach(
                collect($technicianIds)->mapWithKeys(fn ($id) => [$id => ['role' => ProjectRole::Technician->value]])->all()
            );

            AuditLogger::log('project.created', $project, changes: [
                'form_source' => $formSource,
                'track_form_source' => $trackFormSource,
            ], user: $by);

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
        ], $by, 'copy', $source, trackFormSource: 'copy', trackCopyFrom: $source);

        $copy->forceFill(['settings' => $source->settings, 'duplicated_from_id' => $source->id])->save();
        AuditLogger::log('project.duplicated', $copy, changes: ['from' => $source->uuid], user: $by);

        return $copy;
    }

    /**
     * Substitui as perguntas de um formulário do projeto pelas do mesmo formulário de outro projeto.
     *
     * Só quando o formulário pode ser editado (rascunho, ou desbloqueado pelo responsável): fica à espera
     * de "Publicar" como qualquer outra alteração. Perguntas que ainda não foram publicadas são apagadas;
     * as publicadas (podem ter respostas) nunca se apagam: com a mesma chave e tipo são atualizadas (as
     * opções antigas que deixarem de existir ficam ocultas), as restantes são desativadas. Uma pergunta
     * copiada cuja chave já está publicada com outro tipo recebe uma chave nova (e as condições que a
     * referem são atualizadas).
     *
     * @return array{copied: int, updated: int, deactivated: int, deleted: int}
     */
    public function replaceFormFrom(Project $target, Project $source, User $by, FormKind $kind = FormKind::Record): array
    {
        if ($target->is($source)) {
            throw new ProjectRuleException('Escolha outro projeto.');
        }
        if (! $this->canEditForm($target, $by, $kind)) {
            throw new ProjectRuleException(ucfirst($kind->noun()).' está bloqueado: não pode ser substituído.');
        }
        $incoming = $this->fieldsOf($source, $kind);
        if ($incoming === []) {
            throw new ProjectRuleException("O projeto \"{$source->name}\" não tem {$kind->noun()} com perguntas.");
        }

        return DB::transaction(function () use ($target, $source, $by, $kind, $incoming) {
            $existing = $target->formFieldsOf($kind)->get()->keyBy('field_key');
            $published = $existing->filter(fn (ProjectFormField $f) => $this->isFieldPublished($f));
            $stats = ['copied' => 0, 'updated' => 0, 'deactivated' => 0, 'deleted' => 0];

            // 1. chaves: uma chave publicada com outro tipo não pode ser reutilizada → chave nova
            $taken = $existing->keys()->all();
            $rename = [];
            foreach ($incoming as $f) {
                $old = $published->get($f['field_key']);
                if ($old && $old->type->value !== $f['type']) {
                    $base = $f['field_key'];
                    $key = $base.'_2';
                    for ($i = 3; in_array($key, $taken, true) || collect($incoming)->contains('field_key', $key); $i++) {
                        $key = "{$base}_{$i}";
                    }
                    $rename[$base] = $key;
                    $taken[] = $key;
                }
            }
            $incoming = array_map(fn ($f) => [
                ...$f,
                'field_key' => $rename[$f['field_key']] ?? $f['field_key'],
                'conditional_logic' => $this->renameInLogic($f['conditional_logic'], $rename),
            ], $incoming);
            $incomingKeys = array_column($incoming, 'field_key');

            // 2. o que já lá estava e não vem na cópia: apagar (não publicado) ou desativar (publicado)
            foreach ($existing as $key => $f) {
                if (in_array($key, $incomingKeys, true)) {
                    continue;
                }
                if ($published->has($key)) {
                    $f->update(['active' => false]);
                    $stats['deactivated']++;
                } else {
                    $f->delete();
                    $stats['deleted']++;
                }
            }

            // 3. perguntas copiadas, pela ordem do projeto de origem
            foreach (array_values($incoming) as $i => $f) {
                $f['order'] = ($i + 1) * 10;
                $current = $existing->get($f['field_key']);
                if ($current) {
                    if ($published->has($f['field_key'])) {
                        $f['options'] = $this->keepPublishedOptions($current->options, $f['options']);
                    }
                    $current->update(collect($f)->except(['form', 'field_key'])->all());
                    $stats['updated']++;
                } else {
                    $target->formFieldsOf($kind)->create(['form' => $kind] + $f);
                    $stats['copied']++;
                }
            }

            AuditLogger::log('form.replaced', $target, changes: [
                'form' => $kind->value, 'from_project' => $source->uuid, 'renamed' => $rename, ...$stats,
            ], user: $by);

            return $stats;
        });
    }

    /** Opções publicadas que a cópia não traz ficam ocultas (respostas antigas continuam legíveis). */
    private function keepPublishedOptions(?array $old, ?array $new): ?array
    {
        if ($old === null) {
            return $new;
        }
        $values = array_map('strval', array_column($new ?? [], 'value'));
        foreach ($old as $o) {
            if (! in_array((string) $o['value'], $values, true)) {
                $new[] = ['value' => (string) $o['value'], 'label' => $o['label'], 'hidden' => true];
            }
        }

        return $new;
    }

    /** Atualiza as referências a perguntas renomeadas numa condição ("mostrar se…"). */
    private function renameInLogic(?array $logic, array $rename): ?array
    {
        if ($logic === null || $rename === []) {
            return $logic;
        }
        array_walk_recursive($logic, function (&$value, $key) use ($rename) {
            if ($key === 'field' && is_string($value) && isset($rename[$value])) {
                $value = $rename[$value];
            }
        });

        return $logic;
    }

    /** Campos de um formulário de um projeto prontos para recriar noutro (sem ids). */
    private function fieldsOf(Project $project, FormKind $kind): array
    {
        return $project->formFieldsOf($kind)->get()->map(fn (ProjectFormField $f) => [
            'form' => $kind,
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
            foreach (FormKind::cases() as $kind) {
                // o formulário do percurso é opcional: só se publica se tiver perguntas
                $empty = ! $project->formFieldsOf($kind)->where('active', true)->exists();
                if ($project->{$kind->currentColumn()} !== null || ($kind === FormKind::Track && $empty)) {
                    continue;
                }
                $version = $this->publisher->publish($project, $by, $kind);
                $project->refresh();
                $this->forgetPublished($project, $kind);
                AuditLogger::log('form.version_published', $project, changes: ['form' => $kind->value, 'version' => $version->version], user: $by);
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

        $project->forceFill(['status' => $status, 'form_unlocked_at' => null, 'track_form_unlocked_at' => null])->save();
        AuditLogger::log('project.status_changed', $project, changes: ['status' => $status->value], user: $by);
    }

    public function archive(Project $project, User $by): void
    {
        $project->forceFill(['archived_at' => now(), 'form_unlocked_at' => null, 'track_form_unlocked_at' => null])->save();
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

    /** Formulário do percurso ainda sem nenhuma versão num projeto já ativado (pode ser criado agora). */
    public function isNewTrackForm(Project $project, FormKind $kind): bool
    {
        return $kind === FormKind::Track
            && in_array($project->status, [ProjectStatus::Active, ProjectStatus::Paused], true)
            && ! $project->isArchived()
            && $project->current_track_form_version_id === null;
    }

    private function isUnlocked(Project $project, FormKind $kind): bool
    {
        return $project->{$kind->unlockedColumn()} !== null || $this->isNewTrackForm($project, $kind);
    }

    /** Pode editar as perguntas agora? */
    public function canEditForm(Project $project, User $user, FormKind $kind = FormKind::Record): bool
    {
        if (! $user->isAdmin() || $project->isArchived()) {
            return false;
        }

        return $project->status === ProjectStatus::Draft
            || ($this->isUnlocked($project, $kind) && $this->isOwner($project, $user));
    }

    public function formLockReason(Project $project, User $user, FormKind $kind = FormKind::Record): ?string
    {
        if ($this->canEditForm($project, $user, $kind)) {
            return null;
        }
        $Noun = ucfirst($kind->noun());
        if ($project->isArchived() || $project->status === ProjectStatus::Completed) {
            return "Projeto concluído ou arquivado: {$kind->noun()} não pode ser alterado.";
        }
        if (! $this->isOwner($project, $user)) {
            return "{$Noun} está bloqueado. Só o responsável pelo projeto (".($project->owner?->name ?? '—').') pode abrir uma exceção.';
        }

        return $kind === FormKind::Track
            ? "{$Noun} está bloqueado. Use \"Desbloquear formulário do percurso\" para publicar uma nova versão."
            : 'Formulário bloqueado. Use "Desbloquear formulário" para publicar uma nova versão.';
    }

    public function canUnlockForm(Project $project, User $user, FormKind $kind = FormKind::Record): bool
    {
        return $this->isOwner($project, $user)
            && $project->{$kind->unlockedColumn()} === null
            && $project->{$kind->currentColumn()} !== null
            && in_array($project->status, [ProjectStatus::Active, ProjectStatus::Paused], true)
            && ! $project->isArchived();
    }

    public function unlockForm(Project $project, User $by, FormKind $kind = FormKind::Record): void
    {
        if (! $this->canUnlockForm($project, $by, $kind)) {
            throw new ProjectRuleException("Só o responsável pelo projeto pode desbloquear {$kind->noun()} de um projeto ativo.");
        }

        $project->forceFill([$kind->unlockedColumn() => now()])->save();
        AuditLogger::log('form.unlocked', $project, changes: ['form' => $kind->value], user: $by);
    }

    /** Há alterações à espera de "Publicar"? (desbloqueado, ou formulário do percurso novo com perguntas) */
    public function canPublish(Project $project, User $user, FormKind $kind = FormKind::Record): bool
    {
        if (! $this->isOwner($project, $user) || $project->isArchived() || $project->status === ProjectStatus::Draft) {
            return false;
        }
        if ($this->isNewTrackForm($project, $kind)) {
            return $project->trackFormFields()->where('active', true)->exists();
        }

        return $project->{$kind->unlockedColumn()} !== null;
    }

    /** Publica as alterações como nova versão e volta a bloquear. */
    public function publishNewVersion(Project $project, User $by, string $reason, FormKind $kind = FormKind::Record): void
    {
        if (! $this->canPublish($project, $by, $kind)) {
            throw new ProjectRuleException(ucfirst($kind->noun()).' não está desbloqueado para publicação.');
        }
        if (trim($reason) === '') {
            throw new ProjectRuleException('Indique o motivo da alteração.');
        }

        DB::transaction(function () use ($project, $by, $reason, $kind) {
            $before = $project->currentFormVersionOf($kind)?->fields() ?? [];
            $version = $this->publisher->publish($project, $by, $kind);
            $this->forgetPublished($project, $kind);
            $after = $version->fields();

            $project->forceFill([$kind->unlockedColumn() => null])->save();

            AuditLogger::log('form.version_published', $project, changes: [
                'form' => $kind->value,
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
        return in_array($field->field_key, $this->publishedKeys($field->project_id, $field->form ?? FormKind::Record), true);
    }

    /** @var array<string, list<string>> chaves publicadas por projeto e formulário (cache do pedido: o editor pergunta por cada linha) */
    private array $publishedKeys = [];

    /** @return list<string> */
    private function publishedKeys(int $projectId, FormKind $kind): array
    {
        return $this->publishedKeys["{$projectId}:{$kind->value}"] ??= ProjectFormVersion::where('project_id', $projectId)
            ->where('form', $kind->value)->get()
            ->flatMap(fn (ProjectFormVersion $v) => array_keys($v->fields()))
            ->unique()->values()->all();
    }

    private function forgetPublished(Project $project, FormKind $kind): void
    {
        unset($this->publishedKeys["{$project->id}:{$kind->value}"]);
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

    /** Chave interna a partir do texto da pergunta, única no formulário. */
    public function makeFieldKey(Project $project, string $label, FormKind $kind = FormKind::Record): string
    {
        $base = Str::of(Str::ascii($label))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(48, '')->value() ?: 'pergunta';
        $key = $base;
        $i = 2;
        while ($project->formFieldsOf($kind)->where('field_key', $key)->exists()) {
            $key = "{$base}_{$i}";
            $i++;
        }

        return $key;
    }
}
