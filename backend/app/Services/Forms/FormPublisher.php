<?php

namespace App\Services\Forms;

use App\Enums\FormKind;
use App\Models\Project;
use App\Models\ProjectFormVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Converte o rascunho (project_form_fields) num snapshot imutável e torna-o a versão atual.
 * Serve os dois formulários do projeto: o do registo e o do percurso (FormKind).
 */
class FormPublisher
{
    public function buildSchema(Project $project, FormKind $kind = FormKind::Record): array
    {
        $sections = [];

        foreach ($project->formFieldsOf($kind)->where('active', true)->get() as $field) {
            $sections[$field->section_key] ??= [
                'key' => $field->section_key,
                'label' => $field->section_label,
                'fields' => [],
            ];

            $sections[$field->section_key]['fields'][] = array_filter([
                'key' => $field->field_key,
                'label' => $field->label,
                'type' => $field->type->value,
                'required' => $field->required,
                'options' => $field->options === null ? null : array_map(
                    fn ($o) => array_filter([
                        'value' => (string) $o['value'],
                        'label' => (string) $o['label'],
                        // opção retirada depois de haver respostas: a app deixa de a oferecer
                        'hidden' => ! empty($o['hidden']) ?: null,
                    ], fn ($x) => $x !== null),
                    $field->options,
                ),
                'config' => $field->config ?: null,
                'show_if' => $field->conditional_logic,
                'help_text' => $field->help_text,
            ], fn ($v) => $v !== null);
        }

        return ['sections' => array_values($sections)];
    }

    /** Publica nova versão apenas se o schema mudou; devolve a versão atual. */
    public function publish(Project $project, ?User $by = null, FormKind $kind = FormKind::Record): ProjectFormVersion
    {
        return DB::transaction(function () use ($project, $by, $kind) {
            $project = Project::whereKey($project->id)->lockForUpdate()->first();
            $schema = $this->buildSchema($project, $kind);
            $current = $project->currentFormVersionOf($kind);

            if ($current && $this->sameSchema($current->schema, $schema)) {
                return $current;
            }

            $next = (int) $project->formVersionsOf($kind)->max('version') + 1;
            $schema = ['version' => $next] + $schema;

            $version = $project->formVersionsOf($kind)->create([
                'form' => $kind,
                'version' => $next,
                'schema' => $schema,
                'published_by' => $by?->id,
                'published_at' => now(),
            ]);

            $project->forceFill([$kind->currentColumn() => $version->id])->save();

            return $version;
        });
    }

    private function sameSchema(array $a, array $b): bool
    {
        unset($a['version'], $b['version']);

        return json_encode($a) === json_encode($b);
    }
}
