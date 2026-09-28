<?php

namespace App\Services\Forms;

/**
 * Avalia a lógica condicional dos campos (show_if).
 *
 * Formato:
 *   { "all": [ {"field": "separa_vidro", "op": "eq", "value": true}, ... ] }
 *   { "any": [ ... ] }          — grupos podem ser aninhados
 *
 * Operadores: eq, neq, in, not_in, gt, gte, lt, lte, filled, empty.
 *
 * ATENÇÃO: existe uma implementação equivalente em Dart
 * (mobile/lib/core/forms/condition_evaluator.dart). Ambas são testadas com
 * docs/fixtures/conditions.json — alterar uma implica alterar a outra.
 */
class ConditionEvaluator
{
    public function passes(?array $condition, array $data): bool
    {
        if (empty($condition)) {
            return true;
        }

        if (isset($condition['all'])) {
            foreach ($condition['all'] as $c) {
                if (! $this->passes($c, $data)) {
                    return false;
                }
            }

            return true;
        }

        if (isset($condition['any'])) {
            foreach ($condition['any'] as $c) {
                if ($this->passes($c, $data)) {
                    return true;
                }
            }

            return false;
        }

        return $this->rule($condition, $data);
    }

    private function rule(array $rule, array $data): bool
    {
        $actual = $data[$rule['field'] ?? ''] ?? null;
        $expected = $rule['value'] ?? null;

        return match ($rule['op'] ?? 'eq') {
            'eq' => $this->equals($actual, $expected),
            'neq' => ! $this->equals($actual, $expected),
            'in' => $this->intersects($actual, (array) $expected),
            'not_in' => ! $this->intersects($actual, (array) $expected),
            'gt' => is_numeric($actual) && $actual > $expected,
            'gte' => is_numeric($actual) && $actual >= $expected,
            'lt' => is_numeric($actual) && $actual < $expected,
            'lte' => is_numeric($actual) && $actual <= $expected,
            'filled' => ! $this->isEmpty($actual),
            'empty' => $this->isEmpty($actual),
            default => false,
        };
    }

    /** Para multi_select, "eq" significa "contém o valor". */
    private function equals(mixed $actual, mixed $expected): bool
    {
        if (is_array($actual)) {
            return in_array($expected, $actual, true);
        }

        return $actual === $expected;
    }

    private function intersects(mixed $actual, array $expected): bool
    {
        foreach ((array) $actual as $v) {
            if (in_array($v, $expected, true)) {
                return true;
            }
        }

        return false;
    }

    private function isEmpty(mixed $v): bool
    {
        return $v === null || $v === '' || $v === [];
    }
}
