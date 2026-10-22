<?php

namespace App\Services\Forms\Templates;

/**
 * Formulário do percurso "Circuito de recolha": preenchido na app ao carregar em "Iniciar percurso".
 * Ponto de partida; o administrador acrescenta ou retira perguntas no separador "Formulário do percurso".
 */
class CircuitoTemplate
{
    public static function fields(): array
    {
        $items = [
            ['viatura', 'Matrícula da viatura', 'text', true, 'Ex.: AA-00-AA'],
            ['circuito', 'Circuito', 'text', false, 'Nome ou número do circuito, se existir.'],
            ['equipa', 'Equipa', 'text', false, 'Quem vai no percurso, além de si.'],
            ['observacoes', 'Observações', 'long_text', false, null],
        ];

        return array_map(fn ($f, $i) => [
            'form' => 'track',
            'section_key' => 'percurso',
            'section_label' => 'Percurso',
            'field_key' => $f[0],
            'label' => $f[1],
            'type' => $f[2],
            'required' => $f[3],
            'help_text' => $f[4],
            'order' => ($i + 1) * 10,
        ], $items, array_keys($items));
    }
}
