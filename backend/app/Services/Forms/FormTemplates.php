<?php

namespace App\Services\Forms;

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
}
