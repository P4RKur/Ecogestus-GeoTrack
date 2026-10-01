<?php

namespace Database\Seeders;

use App\Enums\ProjectRole;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;
use App\Services\Forms\FormPublisher;
use App\Services\Forms\Templates\EcopontosTemplate;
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

        $project = Project::firstOrCreate(['code_prefix' => 'SV', 'name' => 'São Vicente (Madeira) — Registo de Ecopontos 2026'], [
            'description' => 'Registo dos pontos de recolha do Município: tipo de ponto e número de contentores de 800 L de cada fileira. '
                .'A localização GPS e a fotografia são registadas automaticamente.',
            'client' => 'Câmara Municipal de São Vicente',
            'country' => 'Portugal',
            'municipality' => 'São Vicente',
            'location' => 'São Vicente, Madeira',
            'start_date' => '2026-10-01',
            'end_date' => null,
            'status' => ProjectStatus::Active,
            'settings' => Project::DEFAULT_SETTINGS,
            'created_by' => $ana->id,
            'owner_id' => $ana->id,
        ]);

        if (! $project->formFields()->exists()) {
            $project->formFields()->createMany(EcopontosTemplate::fields());
        }
        $publisher->publish($project, $ana);

        $project->members()->syncWithoutDetaching(
            $techs->mapWithKeys(fn ($u) => [$u->id => ['role' => ProjectRole::Technician->value]])->all()
            + [$ana->id => ['role' => ProjectRole::Manager->value]]
        );
    }
}
