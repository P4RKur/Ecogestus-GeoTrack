<?php

namespace App\Services\Forms\Templates;

/**
 * Formulário "Registo de ecopontos" (São Vicente, Madeira), segundo as orientações do técnico:
 * cada registo é um ponto de recolha e indica só quantos contentores de 800 L há de cada tipo.
 *
 * A localização GPS e as fotografias não aparecem aqui: são colunas estruturadas do registo,
 * recolhidas automaticamente em todos os projetos.
 */
class EcopontosTemplate
{
    public static function fields(): array
    {
        $opts = fn (array $pairs) => array_map(fn ($v, $l) => ['value' => (string) $v, 'label' => $l], array_keys($pairs), $pairs);

        $items = [
            ['tipo_ponto', 'Tipo de ponto', 'single_select', $opts([
                'indiferenciado_isolado' => 'Indiferenciado isolado',
                'ecoponto_completo' => 'Ecoponto completo',
                'ecoponto_incompleto' => 'Ecoponto incompleto',
                'outro' => 'Outro',
            ])],
            // só aparece (e só é guardado) quando o tipo de ponto é "Outro"
            ['tipo_ponto_outro', 'Qual?', 'text', null, false, ['all' => [['field' => 'tipo_ponto', 'op' => 'eq', 'value' => 'outro']]]],
            ['contentores_indiferenciados', 'N.º de contentores de indiferenciados (800 L)', 'counter'],
            ['contentores_papel_cartao', 'N.º de contentores de papel/cartão (800 L)', 'counter'],
            ['contentores_embalagens', 'N.º de contentores de embalagens (800 L)', 'counter'],
            ['contentores_vidro', 'N.º de contentores de vidro (800 L)', 'counter'],
        ];

        return array_map(fn ($f, $i) => [
            'section_key' => 'ponto_recolha',
            'section_label' => 'Ponto de recolha',
            'field_key' => $f[0],
            'label' => $f[1],
            'type' => $f[2],
            'required' => $f[4] ?? true,
            'options' => $f[3] ?? null,
            'conditional_logic' => $f[5] ?? null,
            // contadores: nunca negativos; 0 é uma resposta válida (o técnico confirma-a com um toque)
            'config' => $f[2] === 'counter' ? ['min' => 0] : null,
            'help_text' => $f[2] === 'counter' ? 'Indique 0 se não existir nenhum.' : null,
            'order' => ($i + 1) * 10,
        ], $items, array_keys($items));
    }
}
