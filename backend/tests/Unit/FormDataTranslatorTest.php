<?php

namespace Tests\Unit;

use App\Services\Forms\FormDataTranslator;
use PHPUnit\Framework\TestCase;

class FormDataTranslatorTest extends TestCase
{
    private function schema(array $fields): array
    {
        return ['version' => 1, 'sections' => [['key' => 's', 'label' => 'S', 'fields' => $fields]]];
    }

    private function source(): array
    {
        return $this->schema([
            ['key' => 'tipo_ponto', 'type' => 'single_select', 'label' => 'Tipo de ponto', 'options' => [
                ['label' => 'Indiferenciado isolado', 'value' => 'indiferenciado_isolado'], ['label' => 'Outro', 'value' => 'outro']]],
            ['key' => 'contentores_papel_cartao', 'type' => 'counter', 'label' => 'N.º de contentores de papel/cartão'],
            ['key' => 'volume_papel', 'type' => 'single_select', 'label' => 'Volume dos contentores de papel/cartão', 'options' => [
                ['label' => '120 L', 'value' => '120_l']]],
            ['key' => 'existem_outros_contentores', 'type' => 'boolean', 'label' => 'Existem outros contentores?'],
            ['key' => 'obsercacoes_gerais', 'type' => 'long_text', 'label' => 'Obsercações gerais'],
            ['key' => 'so_no_teste', 'type' => 'text', 'label' => 'Pergunta que já não existe'],
        ]);
    }

    private function target(): array
    {
        return $this->schema([
            ['key' => 'tipo_de_ponto', 'type' => 'single_select', 'label' => 'Tipo de ponto', 'options' => [
                ['label' => 'Indiferenciado isolado', 'value' => 'indiferenciado_isolado_1'], ['label' => 'Outro', 'value' => 'outro']]],
            ['key' => 'n_o_de_contentores_de_papel_cartao', 'type' => 'counter', 'label' => 'Nº de contentores de papel / cartão'],
            ['key' => 'volume_dos_contentores_de_papel_cartao', 'type' => 'single_select', 'label' => 'Volume dos contentores de papel/cartão', 'options' => [
                ['label' => '120 L', 'value' => '120l']]],
            ['key' => 'existem_outros_tipos_de_contentores', 'type' => 'single_select', 'label' => 'Existem outros tipos de contentores?', 'options' => [
                ['label' => 'Sim', 'value' => 'sim'], ['label' => 'Não', 'value' => 'nao']]],
            ['key' => 'observacoes_gerais', 'type' => 'long_text', 'label' => 'Observações gerais'],
        ]);
    }

    public function test_answers_follow_questions_and_options_with_the_same_text(): void
    {
        $t = new FormDataTranslator($this->source(), $this->target(), ['existem_outros_contentores' => 'existem_outros_tipos_de_contentores']);

        $r = $t->translate([
            'tipo_ponto' => 'indiferenciado_isolado',
            'contentores_papel_cartao' => 2,
            'volume_papel' => '120_l',
            'existem_outros_contentores' => false,
            'obsercacoes_gerais' => 'Precisa de ecoponto completo',
            'so_no_teste' => null,
        ]);

        $this->assertSame([], $r['problems']);
        $this->assertSame([
            'tipo_de_ponto' => 'indiferenciado_isolado_1',
            'n_o_de_contentores_de_papel_cartao' => 2,
            'volume_dos_contentores_de_papel_cartao' => '120l',
            'existem_outros_tipos_de_contentores' => 'nao',
            'observacoes_gerais' => 'Precisa de ecoponto completo',
        ], $r['data']);

        $how = collect($t->mapping())->mapWithKeys(fn ($row) => [$row[0] => $row[2]]);
        $this->assertSame('mesmo texto', $how['Tipo de ponto (tipo_ponto)']);
        $this->assertSame('texto semelhante', $how['Obsercações gerais (obsercacoes_gerais)']);
        $this->assertSame('manual', $how['Existem outros contentores? (existem_outros_contentores)']);
    }

    public function test_answer_without_matching_question_is_reported_unless_discarded(): void
    {
        $t = new FormDataTranslator($this->source(), $this->target());
        $this->assertNotEmpty($t->translate(['so_no_teste' => 'x'])['problems']);

        $t = new FormDataTranslator($this->source(), $this->target(), ['so_no_teste' => '-']);
        $this->assertSame(['data' => [], 'problems' => []], $t->translate(['so_no_teste' => 'x']));
    }

    public function test_hand_written_answer_accepts_option_text(): void
    {
        $t = new FormDataTranslator($this->source(), $this->target());

        $this->assertSame('nao', $t->targetValue('existem_outros_tipos_de_contentores', 'Não'));
        $this->assertSame('120l', $t->targetValue('volume_dos_contentores_de_papel_cartao', '120 L'));
        $this->assertSame(FormDataTranslator::NO_MATCH, $t->targetValue('existem_outros_tipos_de_contentores', 'Talvez'));
    }
}
