<?php

namespace App\Support;

use App\Enums\FieldType;
use App\Models\ProjectFormVersion;
use App\Services\Forms\ConditionEvaluator;

/** Respostas de um registo em texto legível, pela ordem e secções do formulário usado. */
class FormAnswers
{
    /**
     * @return list<array{section: string, rows: list<array{key: string, label: string, value: string}>}>
     */
    public static function sections(?ProjectFormVersion $form, array $data): array
    {
        if (! $form) {
            return [['section' => 'Respostas', 'rows' => collect($data)
                ->map(fn ($v, $k) => ['key' => $k, 'label' => $k, 'value' => self::scalar($v)])->values()->all()]];
        }

        $conditions = new ConditionEvaluator;
        $out = [];

        foreach ($form->schema['sections'] ?? [] as $section) {
            $rows = [];
            foreach ($section['fields'] ?? [] as $field) {
                $type = FieldType::tryFrom($field['type'] ?? '');
                if (! $type || $type->storedOutsideFormData() || ! $conditions->passes($field['show_if'] ?? null, $data)) {
                    continue;
                }
                if (! array_key_exists($field['key'], $data)) {
                    continue;
                }
                $rows[] = ['key' => $field['key'], 'label' => $field['label'], 'value' => self::format($type, $field, $data[$field['key']])];
            }
            if ($rows) {
                $out[] = ['section' => $section['label'], 'rows' => $rows];
            }
        }

        return $out;
    }

    public static function format(FieldType $type, array $field, mixed $value): string
    {
        $label = fn ($v) => collect($field['options'] ?? [])->firstWhere('value', (string) $v)['label'] ?? (string) $v;
        $unit = isset($field['config']['unit']) ? ' '.$field['config']['unit'] : '';

        return match ($type) {
            FieldType::Boolean => $value ? 'Sim' : 'Não',
            FieldType::SingleSelect => $label($value),
            FieldType::MultiSelect => collect((array) $value)->map($label)->implode(', '),
            FieldType::Rating => $value.' / '.($field['config']['max'] ?? 5),
            FieldType::Slider => $value.($unit ?: ' %'),
            FieldType::Integer, FieldType::Decimal, FieldType::Counter => $value.$unit,
            FieldType::Date => \Illuminate\Support\Carbon::parse($value)->format('d/m/Y'),
            default => self::scalar($value),
        };
    }

    private static function scalar(mixed $v): string
    {
        return is_array($v) ? implode(', ', $v) : (is_bool($v) ? ($v ? 'Sim' : 'Não') : (string) $v);
    }
}
