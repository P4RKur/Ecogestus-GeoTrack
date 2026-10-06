<?php

namespace App\Services\Forms;

use App\Enums\FieldType;
use Illuminate\Support\Str;

/**
 * Traduz respostas de um formulário para outro equivalente cujas perguntas têm identificadores
 * diferentes (ex.: o mesmo formulário recriado noutro servidor). Cada pergunta de origem passa para
 * a de destino com o mesmo identificador, senão com o mesmo texto, senão com texto quase igual
 * (gralhas); as opções passam pela opção com o mesmo texto. Correspondências manuais têm prioridade.
 */
class FormDataTranslator
{
    /** Resposta sem opção correspondente no destino (false é uma resposta válida: "Não"). */
    public const NO_MATCH = '__geotrack_sem_correspondencia__';

    /** @var array<string, array{to: ?string, how: string}> */
    private array $fields = [];

    /** @var array<string, array> */
    private array $source;

    /** @var array<string, array> */
    private array $target;

    /** @param array<string, string> $manual origem => destino ('-' = descartar) */
    public function __construct(array $sourceSchema, array $targetSchema, array $manual = [])
    {
        $this->source = self::flatten($sourceSchema);
        $this->target = self::flatten($targetSchema);
        $byLabel = collect($this->target)->groupBy(fn ($f) => self::norm($f['label'] ?? ''));

        foreach ($this->source as $key => $f) {
            $label = self::norm($f['label'] ?? '');
            $this->fields[$key] = match (true) {
                array_key_exists($key, $manual) => ['to' => $manual[$key] === '-' ? null : $manual[$key], 'how' => $manual[$key] === '-' ? 'descartada' : 'manual'],
                isset($this->target[$key]) => ['to' => $key, 'how' => 'mesmo identificador'],
                ($byLabel[$label] ?? collect())->count() === 1 => ['to' => $byLabel[$label]->first()['key'], 'how' => 'mesmo texto'],
                default => $this->closest($label),
            };
        }
    }

    /** @return list<array{0: string, 1: string, 2: string}> pergunta de origem, pergunta de destino, como */
    public function mapping(): array
    {
        return collect($this->fields)->map(fn ($m, $key) => [
            ($this->source[$key]['label'] ?? $key)." ({$key})",
            $m['to'] ? (($this->target[$m['to']]['label'] ?? '?')." ({$m['to']})") : '—',
            $m['how'],
        ])->values()->all();
    }

    /** Perguntas de destino que nenhuma de origem preenche. @return list<string> */
    public function unfilledTargets(): array
    {
        $used = collect($this->fields)->pluck('to')->filter()->all();

        return collect($this->target)->keys()->diff($used)->values()->all();
    }

    /**
     * @return array{data: array, problems: list<string>}
     */
    public function translate(array $data): array
    {
        $out = [];
        $problems = [];

        foreach ($data as $key => $value) {
            $to = $this->fields[$key]['to'] ?? null;
            $how = $this->fields[$key]['how'] ?? 'sem correspondência';

            if ($to === null) {
                if ($how !== 'descartada' && $value !== null && $value !== '' && $value !== []) {
                    $problems[] = "pergunta \"{$key}\" sem correspondência";
                }

                continue;
            }
            if (! isset($this->target[$to])) {
                $problems[] = "pergunta de destino \"{$to}\" não existe";

                continue;
            }

            $converted = $this->value($this->source[$key] ?? [], $this->target[$to], $value);
            if ($converted === self::NO_MATCH) {
                $problems[] = 'resposta '.json_encode($value, JSON_UNESCAPED_UNICODE)." de \"{$key}\" sem opção correspondente";

                continue;
            }
            $out[$to] = $converted;
        }

        return ['data' => $out, 'problems' => $problems];
    }

    /**
     * Valor para uma pergunta de destino escrito à mão (--set): numa escolha aceita o texto da opção
     * ("Não", "120 L") ou o identificador; num sim/não aceita Sim/Não/true/false.
     */
    public function targetValue(string $key, string $text): mixed
    {
        $field = $this->target[$key] ?? null;
        if (! $field) {
            return self::NO_MATCH;
        }
        if ($options = collect($field['options'] ?? [])->all()) {
            $o = collect($options)->first(fn ($o) => self::norm($o['label'] ?? '') === self::norm($text) || ($o['value'] ?? null) === $text);

            return $o ? $o['value'] : self::NO_MATCH;
        }

        return match (true) {
            ($field['type'] ?? null) === 'boolean' => match (self::norm($text)) {
                'sim', 'true' => true, 'nao', 'false' => false, default => self::NO_MATCH,
            },
            is_numeric($text) => $text + 0,
            default => $text,
        };
    }

    /** Valor convertido, ou NO_MATCH se não há opção correspondente. */
    private function value(array $from, array $to, mixed $value): mixed
    {
        if ($value === null || $value === '' || $value === [] || $value === FieldType::NOT_APPLICABLE) {
            return $value; // sem resposta / "N/A": igual em qualquer formulário
        }

        $targetOptions = collect($to['options'] ?? []);

        if (is_array($value) && $targetOptions->isNotEmpty()) {
            $mapped = array_map(fn ($v) => $this->option($from, $targetOptions, $v), $value);

            return in_array(self::NO_MATCH, $mapped, true) ? self::NO_MATCH : $mapped;
        }

        // sim/não (boolean) para uma escolha "Sim"/"Não"
        if (is_bool($value) && $targetOptions->isNotEmpty()) {
            $wanted = $value ? 'sim' : 'nao';
            $o = $targetOptions->first(fn ($o) => self::norm($o['label'] ?? '') === $wanted);

            return $o ? $o['value'] : self::NO_MATCH;
        }

        // escolha "Sim"/"Não" para sim/não (boolean)
        if (($to['type'] ?? null) === 'boolean' && is_string($value) && ($from['options'] ?? null)) {
            $label = self::norm(collect($from['options'])->firstWhere('value', $value)['label'] ?? $value);

            return match ($label) { 'sim' => true, 'nao' => false, default => self::NO_MATCH };
        }

        if ($targetOptions->isNotEmpty()) {
            return $this->option($from, $targetOptions, $value);
        }

        return $value;
    }

    private function option(array $from, $targetOptions, mixed $value): mixed
    {
        $label = collect($from['options'] ?? [])->firstWhere('value', $value)['label'] ?? (string) $value;
        $byLabel = $targetOptions->first(fn ($o) => self::norm($o['label'] ?? '') === self::norm($label));

        if ($byLabel) {
            return $byLabel['value'];
        }

        return $targetOptions->contains('value', $value) ? $value : self::NO_MATCH;
    }

    /** @return array{to: ?string, how: string} */
    private function closest(string $label): array
    {
        $best = collect($this->target)
            ->map(fn ($f) => ['key' => $f['key'], 'd' => levenshtein($label, self::norm($f['label'] ?? ''))])
            ->sortBy('d');

        $first = $best->first();
        $second = $best->skip(1)->first();
        $limit = max(2, (int) floor(mb_strlen($label) / 10));

        return $first && $first['d'] <= $limit && (! $second || $second['d'] > $first['d'])
            ? ['to' => $first['key'], 'how' => 'texto semelhante']
            : ['to' => null, 'how' => 'sem correspondência'];
    }

    /** @return array<string, array> */
    private static function flatten(array $schema): array
    {
        return collect($schema['sections'] ?? [])->flatMap(fn ($s) => $s['fields'] ?? [])->keyBy('key')->all();
    }

    /** "N.º de contentores de papel/cartão?" → "n de contentores de papel cartao" */
    public static function norm(string $s): string
    {
        $s = Str::lower(Str::ascii($s));
        $s = preg_replace('/\bn\s*\.?\s*(o|º)\b\.?/u', 'n', $s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s);

        return trim(preg_replace('/\s+/', ' ', $s));
    }
}
