<?php

namespace App\Filament\Support;

use App\Enums\FieldType;
use App\Models\ProjectFormVersion;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;

/**
 * Gera campos Filament a partir de um snapshot de formulário, para o administrador
 * editar respostas. A validação final é sempre a do FormDataValidator (servidor).
 */
class SchemaFormBuilder
{
    /** @return list<Section> */
    public static function sections(ProjectFormVersion $form): array
    {
        $sections = [];

        foreach ($form->schema['sections'] ?? [] as $section) {
            $fields = [];
            foreach ($section['fields'] ?? [] as $f) {
                $type = FieldType::tryFrom($f['type'] ?? '');
                if (! $type || $type->storedOutsideFormData()) {
                    continue;
                }
                $fields[] = self::field($type, $f);
            }
            if ($fields) {
                $sections[] = Section::make($section['label'])->columns(2)->schema($fields);
            }
        }

        return $sections;
    }

    /** Valores guardados → estado dos campos Filament (sim/não usa 1/0). */
    public static function toFormState(ProjectFormVersion $form, array $data): array
    {
        foreach ($form->fields() as $key => $f) {
            if (($f['type'] ?? null) === FieldType::Boolean->value && is_bool($data[$key] ?? null)) {
                $data[$key] = (int) $data[$key];
            }
        }

        return $data;
    }

    /** Converte os valores do Filament (ex: "1"/"0", "12") para os tipos do formulário. */
    public static function normalize(ProjectFormVersion $form, array $answers): array
    {
        foreach ($form->fields() as $key => $f) {
            $v = $answers[$key] ?? null;
            if ($v === null || $v === '' || $v === []) {
                unset($answers[$key]);

                continue;
            }
            $answers[$key] = match (FieldType::tryFrom($f['type'] ?? '')) {
                FieldType::Boolean => filter_var($v, FILTER_VALIDATE_BOOL),
                FieldType::Integer, FieldType::Counter, FieldType::Rating => is_numeric($v) ? (int) $v : $v,
                FieldType::Decimal, FieldType::Slider => is_numeric($v) ? $v + 0 : $v,
                FieldType::MultiSelect => array_values((array) $v),
                default => $v,
            };
        }

        return $answers;
    }

    private static function field(FieldType $type, array $f)
    {
        $path = 'answers.'.$f['key'];
        $options = collect($f['options'] ?? [])->mapWithKeys(fn ($o) => [(string) $o['value'] => $o['label']])->all();
        $cfg = $f['config'] ?? [];

        $component = match ($type) {
            FieldType::LongText => Textarea::make($path)->rows(3)->columnSpanFull(),
            FieldType::Integer, FieldType::Counter, FieldType::Rating => TextInput::make($path)->integer()
                ->minValue($type === FieldType::Rating ? 1 : ($cfg['min'] ?? null))
                ->maxValue($type === FieldType::Rating ? ($cfg['max'] ?? 5) : ($cfg['max'] ?? null))
                ->suffix($cfg['unit'] ?? null),
            FieldType::Decimal, FieldType::Slider => TextInput::make($path)->numeric()
                ->minValue($cfg['min'] ?? null)->maxValue($cfg['max'] ?? null)->suffix($cfg['unit'] ?? ($type === FieldType::Slider ? '%' : null)),
            FieldType::Boolean => ToggleButtons::make($path)->boolean('Sim', 'Não')->inline()->grouped(),
            FieldType::SingleSelect => Select::make($path)->options($options),
            FieldType::MultiSelect => CheckboxList::make($path)->options($options)->columns(2)->columnSpanFull(),
            FieldType::Date => DatePicker::make($path)->native(false)->displayFormat('d/m/Y'),
            FieldType::Time => TimePicker::make($path)->seconds(false),
            FieldType::Email => TextInput::make($path)->email(),
            FieldType::Phone => TextInput::make($path)->tel(),
            default => TextInput::make($path),
        };

        return $component->label($f['label'])->helperText($f['help_text'] ?? null);
    }
}
