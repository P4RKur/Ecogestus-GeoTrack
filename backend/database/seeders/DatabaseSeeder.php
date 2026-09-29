<?php

namespace Database\Seeders;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Forms\FormPublisher;
use App\Services\Forms\Templates\ContentoresTemplate;
use Illuminate\Database\Seeder;

/**
 * Dados de desenvolvimento: cenário do critério de aceitação (ponto 37).
 * Palavra-passe de todos os utilizadores de teste: "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(FormPublisher $publisher): void
    {
        $ana = User::updateOrCreate(['email' => 'admin@geotrack.test'], [
            'name' => 'Ana Admin', 'password' => 'password', 'role' => UserRole::Admin, 'initials' => 'AA',
        ]);

        $techs = collect([
            ['carlos@geotrack.test', 'Carlos Neto', 'CN'],
            ['joao@geotrack.test', 'João Silva', 'JS'],
            ['maria@geotrack.test', 'Maria Santos', 'MS'],
        ])->map(fn ($t) => User::updateOrCreate(['email' => $t[0]], [
            'name' => $t[1], 'password' => 'password', 'role' => UserRole::Technician, 'initials' => $t[2],
        ]));

        $project = Project::firstOrCreate(['code_prefix' => 'SV', 'name' => 'São Vicente — Levantamento de Contentores 2026'], [
            'description' => 'Levantamento e georreferenciação de contentores e caracterização dos pontos de recolha.',
            'client' => 'Câmara Municipal de São Vicente',
            'country' => 'Cabo Verde',
            'municipality' => 'São Vicente',
            'location' => 'São Vicente, Cabo Verde',
            'start_date' => '2026-10-01',
            'end_date' => '2026-11-30',
            'status' => ProjectStatus::Active,
            'settings' => Project::DEFAULT_SETTINGS,
            'created_by' => $ana->id,
            'owner_id' => $ana->id,
        ]);

        if (! $project->formFields()->exists()) {
            $project->formFields()->createMany(ContentoresTemplate::fields());
        }
        $publisher->publish($project, $ana);

        $project->members()->syncWithoutDetaching(
            $techs->mapWithKeys(fn ($u) => [$u->id => ['role' => ProjectRole::Technician->value]])->all()
            + [$ana->id => ['role' => ProjectRole::Manager->value]]
        );
    }
}
