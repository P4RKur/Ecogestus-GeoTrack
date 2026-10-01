<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\Forms\FormDataValidator;
use App\Services\Forms\FormPublisher;
use App\Services\Forms\Templates\EcopontosTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EcopontosTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_form_keeps_order_and_validates_counts(): void
    {
        $project = Project::create([
            'name' => 'São Vicente (Madeira) — Registo de Ecopontos 2026', 'code_prefix' => 'SV',
            'start_date' => '2026-10-01', 'status' => ProjectStatus::Active,
        ]);
        $project->formFields()->createMany(EcopontosTemplate::fields());
        $form = app(FormPublisher::class)->publish($project);

        $keys = collect($form->schema['sections'])->flatMap(fn ($s) => array_column($s['fields'], 'key'))->all();
        $this->assertSame([
            'tipo_ponto', 'tipo_ponto_outro', 'contentores_indiferenciados', 'contentores_papel_cartao', 'contentores_embalagens', 'contentores_vidro',
        ], $keys);

        $validator = app(FormDataValidator::class);
        $answers = [
            'tipo_ponto' => 'ecoponto_incompleto', 'contentores_indiferenciados' => 1,
            'contentores_papel_cartao' => 0, 'contentores_embalagens' => 1, 'contentores_vidro' => 0,
        ];
        $this->assertEmpty($validator->validate($form, $answers)['errors']);
        $this->assertArrayHasKey('contentores_vidro', $validator->validate($form, array_diff_key($answers, ['contentores_vidro' => 1]))['errors']);
        $this->assertArrayHasKey('contentores_papel_cartao', $validator->validate($form, ['contentores_papel_cartao' => -1] + $answers)['errors']);

        // "Qual?" é opcional, só existe com tipo "Outro" e é descartado nos outros tipos
        $this->assertEmpty($validator->validate($form, ['tipo_ponto' => 'outro'] + $answers)['errors']);
        $outro = $validator->validate($form, ['tipo_ponto' => 'outro', 'tipo_ponto_outro' => 'Contentor de óleos'] + $answers);
        $this->assertSame('Contentor de óleos', $outro['data']['tipo_ponto_outro'] ?? null);
        $completo = $validator->validate($form, ['tipo_ponto_outro' => 'texto perdido'] + $answers);
        $this->assertArrayNotHasKey('tipo_ponto_outro', $completo['data'] ?? []);
    }
}
