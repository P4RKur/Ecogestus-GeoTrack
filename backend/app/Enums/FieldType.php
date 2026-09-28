<?php

namespace App\Enums;

enum FieldType: string
{
    case Text = 'text';
    case LongText = 'long_text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case SingleSelect = 'single_select';
    case MultiSelect = 'multi_select';
    case Date = 'date';
    case Time = 'time';
    case Photo = 'photo';
    case Gps = 'gps';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Texto',
            self::LongText => 'Texto longo',
            self::Integer => 'Número',
            self::Decimal => 'Decimal',
            self::Boolean => 'Sim/Não',
            self::SingleSelect => 'Seleção única',
            self::MultiSelect => 'Seleção múltipla',
            self::Date => 'Data',
            self::Time => 'Hora',
            self::Photo => 'Fotografia',
            self::Gps => 'GPS',
        };
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::SingleSelect, self::MultiSelect], true);
    }

    /** Tipos cujo valor não vive em form_data (tratados em colunas / tabela photos). */
    public function storedOutsideFormData(): bool
    {
        return in_array($this, [self::Photo, self::Gps], true);
    }
}
