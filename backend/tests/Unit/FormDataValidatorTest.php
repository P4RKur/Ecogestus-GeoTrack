<?php

namespace Tests\Unit;

use App\Models\ProjectFormVersion;
use App\Services\Forms\ConditionEvaluator;
use App\Services\Forms\FormDataValidator;
use PHPUnit\Framework\TestCase;

class FormDataValidatorTest extends TestCase
{
    private function form(array $options): ProjectFormVersion
    {
        return new ProjectFormVersion(['schema' => ['sections' => [['key' => 'c', 'label' => 'C', 'fields' => [
            ['key' => 'capacidade', 'label' => 'Capacidade', 'type' => 'single_select', 'options' => $options],
            ['key' => 'dificuldades', 'label' => 'Dificuldades', 'type' => 'multi_select', 'options' => $options],
        ]]]]]);
    }

    /** Regressão: o PHP guardou '120' como inteiro 120 no formulário publicado; a app envia "120". */
    public function test_numeric_looking_option_values_match_as_strings(): void
    {
        $legacy = $this->form([['value' => 120, 'label' => '120 L'], ['value' => 240, 'label' => '240 L']]);

        $result = (new FormDataValidator(new ConditionEvaluator))->validate($legacy, [
            'capacidade' => '240',
            'dificuldades' => ['120', '240'],
        ]);

        $this->assertSame([], $result['errors']);
        $this->assertSame('240', $result['data']['capacidade']);
        $this->assertSame(['120', '240'], $result['data']['dificuldades']);
    }

    public function test_unknown_option_is_still_rejected(): void
    {
        $form = $this->form([['value' => '120', 'label' => '120 L']]);

        $result = (new FormDataValidator(new ConditionEvaluator))->validate($form, ['capacidade' => '999']);

        $this->assertArrayHasKey('capacidade', $result['errors']);
    }
}
