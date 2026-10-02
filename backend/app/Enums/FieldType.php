<?php

namespace App\Enums;

/** Tipos de pergunta (docs/FORMULARIOS.md §3). */
enum FieldType: string
{
    case Text = 'text';
    case LongText = 'long_text';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case SingleSelect = 'single_select';
    case MultiSelect = 'multi_select';
    case Rating = 'rating';
    case Slider = 'slider';
    case Counter = 'counter';
    case Date = 'date';
    case Time = 'time';
    case Phone = 'phone';
    case Email = 'email';
    case Note = 'note';
    case Barcode = 'barcode';
    case Photo = 'photo';
    case Gps = 'gps';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Texto',
            self::LongText => 'Texto longo',
            self::Integer => 'Número inteiro',
            self::Decimal => 'Número decimal',
            self::Boolean => 'Sim / Não',
            self::SingleSelect => 'Opção única',
            self::MultiSelect => 'Opção múltipla',
            self::Rating => 'Classificação',
            self::Slider => 'Percentagem / escala',
            self::Counter => 'Contador (− / +)',
            self::Date => 'Data',
            self::Time => 'Hora',
            self::Phone => 'Telefone',
            self::Email => 'Email',
            self::Note => 'Nota informativa',
            self::Barcode => 'Código de barras / QR',
            self::Photo => 'Fotografia específica',
            self::Gps => 'GPS',
        };
    }

    /** Resposta "não se aplica": valor por omissão das perguntas obrigatórias de números e textos (docs/FORMULARIOS.md). */
    public const NOT_APPLICABLE = 'N/A';

    /** Tipos que aceitam "N/A" como resposta. */
    public function acceptsNotApplicable(): bool
    {
        return in_array($this, [self::Integer, self::Decimal, self::Text, self::LongText, self::Phone, self::Email], true);
    }

    public function hasOptions(): bool
    {
        return in_array($this, [self::SingleSelect, self::MultiSelect], true);
    }

    /** Tipos cujo valor não vive em form_data (tratados em colunas / tabela photos, ou sem resposta). */
    public function storedOutsideFormData(): bool
    {
        return in_array($this, [self::Photo, self::Gps, self::Note], true);
    }

    /**
     * Tipos que o editor do painel pode oferecer. Só entram aqui depois de a app móvel
     * os saber mostrar e validar (regra em docs/FORMULARIOS.md §4).
     *
     * @return list<self>
     */
    public static function editorTypes(): array
    {
        return [
            self::SingleSelect, self::MultiSelect, self::Text, self::LongText, self::Integer, self::Decimal,
            self::Rating, self::Boolean, self::Slider, self::Counter, self::Date, self::Time,
            self::Phone, self::Email, self::Note,
        ];
    }
}
