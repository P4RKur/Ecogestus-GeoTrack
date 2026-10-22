<?php

namespace App\Services\Forms;

use App\Services\Forms\Templates\CircuitoTemplate;
use App\Services\Forms\Templates\ContentoresTemplate;

/** Modelos de formulário disponíveis no assistente "Novo projeto". */
class FormTemplates
{
    /** @return array<string, string> chave → nome */
    public static function options(): array
    {
        return [
            'contentores' => 'Levantamento de Contentores (modelo São Vicente)',
            'blank' => 'Em branco',
        ];
    }

    /** @return list<array<string, mixed>> campos prontos para project_form_fields */
    public static function fields(string $key): array
    {
        return match ($key) {
            'contentores' => ContentoresTemplate::fields(),
            default => [],
        };
    }

    /** Pontos de partida do formulário do percurso (opcional). @return array<string, string> */
    public static function trackOptions(): array
    {
        return [
            'none' => 'Sem formulário (o percurso começa logo; pode acrescentar perguntas depois)',
            'circuito' => 'Circuito de recolha (matrícula, circuito, equipa, observações)',
        ];
    }

    /** @return list<array<string, mixed>> campos do formulário do percurso (form = track) */
    public static function trackFields(string $key): array
    {
        return match ($key) {
            'circuito' => CircuitoTemplate::fields(),
            default => [],
        };
    }
}
