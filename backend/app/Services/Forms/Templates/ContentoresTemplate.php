<?php

namespace App\Services\Forms\Templates;

/**
 * Formulário de referência: "São Vicente + Vidro — Ficha de Registo de Visita HORECA",
 * adaptado à identificação e caracterização de contentores.
 *
 * Os campos base (GPS, fotografias, técnico, data) não aparecem aqui: são colunas
 * estruturadas do registo, comuns a todos os projetos.
 */
class ContentoresTemplate
{
    public static function fields(): array
    {
        // (string): o PHP converte chaves como '120' em inteiros; os valores das opções são sempre texto.
        $opts = fn (array $pairs) => array_map(fn ($v, $l) => ['value' => (string) $v, 'label' => $l], array_keys($pairs), $pairs);
        $when = fn (string $field, string $op, mixed $value = null) => ['all' => [array_filter(
            ['field' => $field, 'op' => $op, 'value' => $value], fn ($v) => $v !== null)]];

        $sections = [
            ['identificacao', 'Identificação', [
                ['codigo_contentor', 'Código do contentor', 'text', false, null, null, 'Etiqueta física do contentor, se existir'],
                ['tipo_local', 'Tipo de local', 'single_select', true, $opts([
                    'horeca' => 'HORECA', 'via_publica' => 'Via pública', 'comercio' => 'Comércio',
                    'equipamento_publico' => 'Equipamento público', 'residencial' => 'Residencial', 'outro' => 'Outro',
                ])],
                ['estabelecimento', 'Estabelecimento', 'text', false, null, $when('tipo_local', 'in', ['horeca', 'comercio'])],
                ['circuito', 'Circuito', 'text', false],
                ['freguesia', 'Freguesia', 'text', true],
                ['localidade', 'Localidade', 'text', true],
            ]],
            ['horeca', 'HORECA', [
                ['horeca_tipo_atividade', 'Tipo de atividade', 'single_select', true, $opts([
                    'restaurante' => 'Restaurante', 'bar' => 'Bar / Café', 'hotel' => 'Hotel / Alojamento',
                    'discoteca' => 'Discoteca', 'pastelaria' => 'Pastelaria', 'outro' => 'Outro',
                ]), $when('tipo_local', 'eq', 'horeca')],
                ['horeca_nome', 'Nome', 'text', true, null, $when('tipo_local', 'eq', 'horeca')],
                ['horeca_responsavel', 'Responsável', 'text', false, null, $when('tipo_local', 'eq', 'horeca')],
                ['horeca_telefone', 'Telefone', 'text', false, null, $when('tipo_local', 'eq', 'horeca')],
                ['horeca_email', 'Email', 'text', false, null, $when('tipo_local', 'eq', 'horeca')],
            ]],
            ['vidro', 'Vidro', [
                ['separa_vidro', 'Separa vidro?', 'boolean', true],
                ['vidro_armazenamento', 'Forma de armazenamento', 'single_select', true, $opts([
                    'contentor_proprio' => 'Contentor próprio', 'caixas' => 'Caixas / grades',
                    'sacos' => 'Sacos', 'ecoponto' => 'Leva ao vidrão', 'outro' => 'Outro',
                ]), $when('separa_vidro', 'eq', true)],
                ['vidro_producao', 'Quantidade / produção estimada', 'single_select', false, $opts([
                    'baixa' => 'Baixa (< 1 caixa/semana)', 'media' => 'Média (1–5 caixas/semana)',
                    'alta' => 'Alta (> 5 caixas/semana)',
                ]), $when('separa_vidro', 'eq', true)],
                ['vidro_dificuldades', 'Dificuldades', 'multi_select', false, $opts([
                    'espaco' => 'Falta de espaço', 'frequencia' => 'Frequência de recolha', 'distancia' => 'Vidrão distante',
                    'informacao' => 'Falta de informação', 'tempo' => 'Falta de tempo', 'outra' => 'Outra',
                ])],
            ]],
            ['contentor', 'Contentor', [
                ['contentor_existe', 'Existe contentor no local?', 'boolean', true],
                ['necessita_contentor', 'Necessita de contentor?', 'boolean', true, null, $when('contentor_existe', 'eq', false)],
                ['contentor_tipo', 'Tipo de contentor', 'single_select', true, $opts([
                    'vidro' => 'Vidro', 'indiferenciado' => 'Indiferenciado', 'papel' => 'Papel/cartão',
                    'embalagens' => 'Embalagens', 'organico' => 'Orgânico', 'outro' => 'Outro',
                ]), $when('contentor_existe', 'eq', true)],
                ['contentor_estado', 'Estado', 'single_select', true, $opts([
                    'bom' => 'Bom', 'razoavel' => 'Razoável', 'danificado' => 'Danificado', 'inutilizavel' => 'Inutilizável',
                ]), $when('contentor_existe', 'eq', true)],
                ['contentor_enchimento', 'Nível de enchimento', 'single_select', false, $opts([
                    '0' => 'Vazio', '25' => '¼', '50' => '½', '75' => '¾', '100' => 'Cheio', 'transbordo' => 'A transbordar',
                ]), $when('contentor_existe', 'eq', true)],
                ['contentor_acessibilidade', 'Acessibilidade', 'single_select', false, $opts([
                    'boa' => 'Boa', 'condicionada' => 'Condicionada', 'ma' => 'Má',
                ]), $when('contentor_existe', 'eq', true)],
                ['contentor_identificado', 'Contentor identificado?', 'boolean', false, null, $when('contentor_existe', 'eq', true)],
                ['contentor_numero', 'Número de contentores', 'integer', false, null, $when('contentor_existe', 'eq', true)],
                ['contentor_capacidade', 'Capacidade (L)', 'single_select', false, $opts([
                    '120' => '120 L', '240' => '240 L', '360' => '360 L', '800' => '800 L', '1100' => '1100 L',
                    '2500' => '2,5 m³', '3000' => '3 m³', 'outra' => 'Outra',
                ]), $when('contentor_existe', 'eq', true)],
            ]],
            ['observacoes', 'Observações', [
                ['observacoes', 'Observações', 'long_text', false],
            ]],
        ];

        $order = 0;
        $fields = [];

        foreach ($sections as [$sectionKey, $sectionLabel, $items]) {
            foreach ($items as $f) {
                $fields[] = [
                    'section_key' => $sectionKey,
                    'section_label' => $sectionLabel,
                    'field_key' => $f[0],
                    'label' => $f[1],
                    'type' => $f[2],
                    'required' => $f[3],
                    'options' => $f[4] ?? null,
                    'conditional_logic' => $f[5] ?? null,
                    'help_text' => $f[6] ?? null,
                    'order' => $order += 10,
                ];
            }
        }

        return $fields;
    }
}
