<?php

namespace App\Services\Forms;

use App\Enums\FieldType;
use App\Models\ProjectFormVersion;

/**
 * Valida e normaliza form_data contra um snapshot de formulário.
 *
 * - campos ocultos pela lógica condicional são removidos (não são obrigatórios);
 * - chaves desconhecidas são descartadas;
 * - campos de tipo photo/gps não vivem em form_data.
 */
class FormDataValidator
{
    public function __construct(private ConditionEvaluator $conditions) {}

    /**
     * @return array{data: array, errors: array<string, string[]>}
     */
    public function validate(ProjectFormVersion $form, array $input, bool $requireComplete = true): array
    {
        $data = [];
        $errors = [];

        foreach ($form->fields() as $key => $field) {
            $type = FieldType::tryFrom($field['type'] ?? '');

            if (! $type || $type->storedOutsideFormData()) {
                continue;
            }

            if (! $this->conditions->passes($field['show_if'] ?? null, $input)) {
                continue;
            }

            $value = $input[$key] ?? null;

            if ($value === null || $value === '' || $value === []) {
                if ($requireComplete && ($field['required'] ?? false)) {
                    $errors[$key][] = 'Campo obrigatório.';
                }

                continue;
            }

            [$ok, $normalized] = $this->cast($type, $value, $field);

            if (! $ok) {
                $errors[$key][] = 'Valor inválido.';

                continue;
            }

            $data[$key] = $normalized;
        }

        return ['data' => $data, 'errors' => $errors];
    }

    /** @return array{0: bool, 1: mixed} */
    private function cast(FieldType $type, mixed $v, array $field): array
    {
        // Os valores das opções são sempre texto. Formulários antigos podem ter "120" guardado
        // como número 120 (o PHP converte chaves numéricas), por isso comparamos como texto.
        $allowed = array_map('strval', array_column($field['options'] ?? [], 'value'));
        $str = fn ($x) => is_scalar($x) ? (string) $x : null;

        return match ($type) {
            FieldType::Text, FieldType::LongText => is_scalar($v) ? [true, trim((string) $v)] : [false, null],
            FieldType::Integer => filter_var($v, FILTER_VALIDATE_INT) !== false ? [true, (int) $v] : [false, null],
            FieldType::Decimal => is_numeric($v) ? [true, (float) $v] : [false, null],
            FieldType::Boolean => is_bool($v) ? [true, $v] : [false, null],
            FieldType::SingleSelect => in_array($str($v), $allowed, true) ? [true, $str($v)] : [false, null],
            FieldType::MultiSelect => is_array($v) && array_diff(array_map($str, $v), $allowed) === []
                ? [true, array_values(array_unique(array_map($str, $v)))] : [false, null],
            FieldType::Date => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? [true, $v] : [false, null],
            FieldType::Time => is_string($v) && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $v) ? [true, $v] : [false, null],
            default => [false, null],
        };
    }
}
