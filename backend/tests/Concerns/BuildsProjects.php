<?php

namespace Tests\Concerns;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Forms\FormPublisher;
use Database\Seeders\Forms\SaoVicenteContentoresForm;
use Illuminate\Support\Str;

trait BuildsProjects
{
    protected function technician(array $attrs = []): User
    {
        return User::factory()->create(['role' => UserRole::Technician] + $attrs);
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => UserRole::Admin]);
    }

    protected function saoVicente(array $members = [], array $attrs = []): Project
    {
        $project = Project::create($attrs + [
            'name' => 'São Vicente — Contentores 2026',
            'code_prefix' => 'SV',
            'start_date' => '2026-10-01',
            'status' => ProjectStatus::Active,
        ]);
        $project->formFields()->createMany(SaoVicenteContentoresForm::fields());
        app(FormPublisher::class)->publish($project);

        foreach ($members as $user) {
            $project->members()->attach($user->id, ['role' => ProjectRole::Technician->value]);
        }

        return $project->fresh();
    }

    /** Payload válido para o formulário São Vicente, com possíveis substituições. */
    protected function recordPayload(Project $project, array $overrides = []): array
    {
        return array_replace_recursive([
            'uuid' => (string) Str::uuid7(),
            'project_uuid' => $project->uuid,
            'form_version' => 1,
            'status' => 'complete',
            'latitude' => 16.8864123,
            'longitude' => -24.9885456,
            'gps_accuracy' => 4.2,
            'altitude' => 32,
            'location_timestamp' => '2026-10-02T10:41:00+00:00',
            'client_created_at' => '2026-10-02T10:42:00+00:00',
            'form_data' => [
                'tipo_local' => 'via_publica',
                'freguesia' => 'Nossa Senhora da Luz',
                'localidade' => 'Mindelo',
                'separa_vidro' => false,
                'contentor_existe' => true,
                'contentor_tipo' => 'vidro',
                'contentor_estado' => 'bom',
            ],
            'photos' => [],
        ], $overrides);
    }
}
