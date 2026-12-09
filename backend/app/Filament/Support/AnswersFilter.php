<?php

namespace App\Filament\Support;

use App\Enums\FieldType;
use App\Models\Project;
use App\Models\ProjectFormVersion;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtro "Respostas": registos cujas respostas cumprem uma ou mais condições (todas).
 * Só aparece com um projeto escolhido; as perguntas vêm do formulário atual desse projeto — do filtro "Projeto"
 * ou do projeto da página (separador Registos do projeto).
 */
class AnswersFilter
{
    private const CHOICE = ['single_select', 'multi_select', 'boolean'];

    private const NUMBER = ['integer', 'decimal', 'counter', 'slider', 'rating'];

    public static function make(?Project $fixedProject = null): Filter
    {
        // No formulário conta o projeto escolhido (ainda por aplicar); na pesquisa e nos indicadores, o aplicado.
        $catalog = fn ($livewire, bool $applied = false) => self::catalog($fixedProject, $livewire, $applied);

        return Filter::make('answers')
            ->label('Respostas')
            ->schema([
                Repeater::make('conditions')
                    ->label('Respostas')
                    ->hiddenLabel()
                    // Só com um projeto: o do separador Registos do projeto ou o escolhido no filtro "Projeto".
                    // (Avaliado ao desenhar: esconder o filtro inteiro só reagia no pedido seguinte.)
                    ->visible(fn ($livewire) => $fixedProject !== null || self::selectedProjectId($livewire) !== null)
                    ->defaultItems(0)
                    ->addActionLabel('Filtrar por resposta')
                    ->addActionAlignment(Alignment::Start)
                    ->reorderable(false)
                    ->itemLabel(fn (array $state, $livewire) => $catalog($livewire)[$state['field'] ?? '']['label'] ?? null)
                    ->schema([
                        Select::make('field')
                            ->label('Pergunta')
                            ->options(fn ($livewire) => collect($catalog($livewire))->mapWithKeys(fn ($f, $k) => [$k => $f['label']]))
                            ->searchable()
                            ->required()
                            ->live(),
                        Select::make('op')
                            ->label('Condição')
                            ->options(fn (Get $get, $livewire) => self::operators($catalog($livewire)[$get('field')]['type'] ?? null))
                            ->default(fn (Get $get, $livewire) => array_key_first(self::operators($catalog($livewire)[$get('field')]['type'] ?? null)))
                            ->selectablePlaceholder(false)
                            ->live()
                            ->visible(fn (Get $get) => filled($get('field'))),
                        Select::make('values')
                            ->label('Valor(es)')
                            ->multiple()
                            ->options(fn (Get $get, $livewire) => $catalog($livewire)[$get('field')]['options'] ?? [])
                            ->visible(fn (Get $get, $livewire) => in_array($catalog($livewire)[$get('field')]['type'] ?? null, self::CHOICE, true)
                                && in_array($get('op'), ['is', 'is_not'], true)),
                        DatePicker::make('date')
                            ->label('Data')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->visible(fn (Get $get, $livewire) => ($catalog($livewire)[$get('field')]['type'] ?? null) === 'date'
                                && in_array($get('op'), ['eq', 'gte', 'lte'], true)),
                        TextInput::make('text')
                            ->label('Valor')
                            ->visible(fn (Get $get, $livewire) => ! in_array($catalog($livewire)[$get('field')]['type'] ?? 'x', [...self::CHOICE, 'date'], true)
                                && filled($get('field'))
                                && ! in_array($get('op'), ['filled', 'empty'], true)),
                    ])
                    ->columns(1),
            ])
            ->query(function (Builder $query, array $data, $livewire) use ($catalog) {
                foreach ($data['conditions'] ?? [] as $c) {
                    $field = $catalog($livewire, true)[$c['field'] ?? ''] ?? null;
                    if ($field) {
                        self::apply($query, $c['field'], $field['type'], $c);
                    }
                }
            })
            ->indicateUsing(function (array $data, $livewire) use ($catalog) {
                $out = [];
                foreach ($data['conditions'] ?? [] as $i => $c) {
                    $field = $catalog($livewire, true)[$c['field'] ?? ''] ?? null;
                    if ($field && ($text = self::describe($field, $c))) {
                        $out[] = Indicator::make($text)->removeField("conditions.{$i}");
                    }
                }

                return $out;
            });
    }

    // ================================================================== perguntas disponíveis

    /**
     * @return array<string, array{label: string, type: string, options: array<string, string>}>
     */
    public static function catalog(?Project $fixedProject, $livewire = null, bool $applied = false): array
    {
        $projectId = $fixedProject?->id ?? self::selectedProjectId($livewire, $applied);

        return $projectId === null ? [] : self::build([$projectId]);
    }

    /**
     * Projeto do filtro "Projeto": o escolhido no formulário (ainda por aplicar) ou, com $applied, o já aplicado.
     * Sem projeto não há perguntas — o filtro Respostas não aparece e não filtra.
     */
    private static function selectedProjectId($livewire, bool $applied = false): ?int
    {
        $state = (! $applied && is_array($livewire?->tableDeferredFilters ?? null))
            ? $livewire->tableDeferredFilters
            : ($livewire?->tableFilters ?? []);
        $value = data_get($state, 'project.value');

        return filled($value) && is_numeric($value) ? (int) $value : null;
    }

    private static function build(array $projectIds): array
    {
        // Memorizado só durante o pedido (os filtros consultam o catálogo várias vezes).
        return once(fn () => self::load($projectIds));
    }

    private static function load(array $projectIds): array
    {
        $projects = Project::whereIn('id', $projectIds)->with('currentFormVersion')->get();
        $multi = $projects->count() > 1;
        $out = [];

        foreach ($projects as $project) {
            /** @var ProjectFormVersion|null $form */
            $form = $project->currentFormVersion;
            foreach ($form?->schema['sections'] ?? [] as $section) {
                foreach ($section['fields'] ?? [] as $f) {
                    $type = FieldType::tryFrom($f['type'] ?? '');
                    if (! $type || $type->storedOutsideFormData() || isset($out[$f['key']])) {
                        continue;
                    }
                    $out[$f['key']] = [
                        'label' => $f['label'].' — '.($multi ? $project->name : $section['label']),
                        'type' => $type->value,
                        'options' => $type === FieldType::Boolean
                            ? ['true' => 'Sim', 'false' => 'Não']
                            : collect($f['options'] ?? [])->mapWithKeys(fn ($o) => [(string) $o['value'] => $o['label']])->all(),
                    ];
                }
            }
        }

        return $out;
    }

    /** @return array<string, string> */
    private static function operators(?string $type): array
    {
        return match (true) {
            in_array($type, self::CHOICE, true) => ['is' => 'é', 'is_not' => 'não é', 'filled' => 'está respondida', 'empty' => 'não está respondida'],
            in_array($type, self::NUMBER, true) => ['eq' => '=', 'gte' => '≥', 'lte' => '≤', 'filled' => 'está respondida', 'empty' => 'não está respondida'],
            $type === 'date' => ['eq' => 'é', 'gte' => 'a partir de', 'lte' => 'até', 'filled' => 'está respondida', 'empty' => 'não está respondida'],
            default => ['contains' => 'contém', 'equals' => 'é igual a', 'filled' => 'está respondida', 'empty' => 'não está respondida'],
        };
    }

    // ================================================================== SQL (PostgreSQL jsonb)

    private static function apply(Builder $query, string $key, string $type, array $c): void
    {
        if (! preg_match('/^[a-z0-9_]+$/', $key)) {
            return; // chave interna inválida: nunca a pôr no SQL
        }

        $json = "form_data->'{$key}'";
        $text = "form_data->>'{$key}'";
        $op = $c['op'] ?? null;

        match (true) {
            $op === 'filled' => $query->whereRaw("{$json} is not null"),
            $op === 'empty' => $query->whereRaw("{$json} is null"),

            in_array($type, self::CHOICE, true) => self::applyChoice($query, $json, $text, $type, $op, array_values((array) ($c['values'] ?? []))),

            in_array($type, self::NUMBER, true) && is_numeric($c['text'] ?? null) => $query->whereRaw(
                "(case when {$text} ~ '^-?[0-9]+(\\.[0-9]+)?$' then ({$text})::numeric end) ".self::sqlOp($op).' ?',
                [(float) $c['text']],
            ),

            $type === 'date' && filled($c['date'] ?? null) => $query->whereRaw("{$text} ".self::sqlOp($op).' ?', [substr((string) $c['date'], 0, 10)]),

            filled($c['text'] ?? null) && $op === 'equals' => $query->whereRaw("lower({$text}) = lower(?)", [trim($c['text'])]),
            filled($c['text'] ?? null) => $query->whereRaw("{$text} ilike ?", ['%'.addcslashes(trim($c['text']), '%_\\').'%']),

            default => null,
        };
    }

    private static function applyChoice(Builder $query, string $json, string $text, string $type, ?string $op, array $values): void
    {
        if ($values === []) {
            return;
        }

        $match = function (Builder $q) use ($json, $text, $type, $values) {
            if ($type === 'multi_select') {
                // contém pelo menos um dos valores escolhidos
                $q->where(function (Builder $w) use ($json, $values) {
                    foreach ($values as $v) {
                        $w->orWhereRaw("{$json} @> ?::jsonb", [json_encode([(string) $v])]);
                    }
                });
            } else {
                $q->whereIn(\DB::raw($text), array_map('strval', $values));
            }
        };

        $op === 'is_not'
            ? $query->where(fn (Builder $q) => $q->whereNot($match)->orWhereRaw("{$json} is null"))
            : $query->where($match);
    }

    private static function sqlOp(?string $op): string
    {
        return match ($op) {
            'gte' => '>=',
            'lte' => '<=',
            default => '=',
        };
    }

    private static function describe(array $field, array $c): ?string
    {
        $label = strtok($field['label'], '—');
        $label = trim($label);
        $op = self::operators($field['type'])[$c['op'] ?? ''] ?? null;

        return match (true) {
            ! $op => null,
            in_array($c['op'], ['filled', 'empty'], true) => "{$label} {$op}",
            filled($c['values'] ?? null) => "{$label} {$op} ".collect($c['values'])->map(fn ($v) => $field['options'][$v] ?? $v)->implode(' ou '),
            filled($c['date'] ?? null) => "{$label} {$op} ".\Illuminate\Support\Carbon::parse($c['date'])->format('d/m/Y'),
            filled($c['text'] ?? null) => "{$label} {$op} {$c['text']}",
            default => null,
        };
    }
}
