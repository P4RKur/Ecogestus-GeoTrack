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

    /** Mesmos casos que mobile/test/form_validator_test.dart ("tipos novos (M6)"). */
    public function test_new_field_types_follow_the_same_rules_as_the_app(): void
    {
        $v = new FormDataValidator(new ConditionEvaluator);
        $one = fn (array $field) => new ProjectFormVersion(['schema' => ['sections' => [['key' => 's', 'label' => 'S', 'fields' => [
            ['key' => 'x', 'label' => 'X', 'required' => true] + $field,
        ]]]]]);
        $ok = fn (array $field, $value) => $v->validate($one($field), ['x' => $value])['errors'] === [];

        $this->assertTrue($ok(['type' => 'rating', 'config' => ['max' => 4]], 4));
        $this->assertFalse($ok(['type' => 'rating', 'config' => ['max' => 4]], 5));
        $this->assertTrue($ok(['type' => 'slider'], 75));
        $this->assertFalse($ok(['type' => 'slider'], 120));
        $this->assertTrue($ok(['type' => 'counter', 'config' => ['max' => 10]], 3));
        $this->assertFalse($ok(['type' => 'counter'], -1));
        $this->assertFalse($ok(['type' => 'integer', 'config' => ['min' => 1, 'max' => 50]], 51));
        $this->assertTrue($ok(['type' => 'phone'], '+238 991 23 45'));
        $this->assertFalse($ok(['type' => 'phone'], 'abc'));
        $this->assertTrue($ok(['type' => 'email'], 'bar@mindelo.cv'));
        $this->assertFalse($ok(['type' => 'email'], 'bar@'));

        $note = $v->validate($one(['type' => 'note']), ['x' => 'lixo']);
        $this->assertSame([], $note['errors']);
        $this->assertSame([], $note['data']);
    }

    /** Mesmos casos que FormDefaults/FormValidator na app (docs/FORMULARIOS.md, "Valores por omissão"). */
    public function test_not_applicable_is_accepted_only_for_numbers_and_texts(): void
    {
        $v = new FormDataValidator(new ConditionEvaluator);
        $one = fn (string $type) => new ProjectFormVersion(['schema' => ['sections' => [['key' => 's', 'label' => 'S', 'fields' => [
            ['key' => 'x', 'label' => 'X', 'required' => true, 'type' => $type, 'options' => [['value' => 'a', 'label' => 'A']]],
        ]]]]]);

        foreach (['integer', 'decimal', 'text', 'long_text', 'phone', 'email'] as $type) {
            $r = $v->validate($one($type), ['x' => 'N/A']);
            $this->assertSame([], $r['errors'], $type);
            $this->assertSame('N/A', $r['data']['x'], $type);
        }
        foreach (['counter', 'slider', 'rating', 'boolean', 'single_select', 'multi_select', 'date', 'time'] as $type) {
            $this->assertArrayHasKey('x', $v->validate($one($type), ['x' => 'N/A'])['errors'], $type);
        }
        // só a grafia exata: "n/a" num número continua a ser um valor inválido
        $this->assertArrayHasKey('x', $v->validate($one('integer'), ['x' => 'n/a'])['errors']);
    }
}
