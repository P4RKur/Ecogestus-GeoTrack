<?php

namespace App\Filament\Support;

use Filament\Support\Colors\Color;

/**
 * Paletas do protótipo Figma (figma/src/index.css): verde #0D806B, neutros esverdeados, âmbar e vermelho próprios.
 * Os tons intermédios foram interpolados a partir das cores do Figma; o Filament usa-os em OKLCH.
 */
final class GeoColors
{
    public const PRIMARY = [
        50 => '#e6f3ef',  // --green-pale
        100 => '#cbe8de',
        200 => '#9bd3c1',
        300 => '#62c6a6',  // acento da barra lateral
        400 => '#35a98b',
        500 => '#0e846e',  // escuro q.b. para texto branco (≥ 4,5:1): o Filament usa-o no hover dos botões
        600 => '#0d806b',  // --green
        700 => '#075f51',  // --green-dark
        800 => '#0a4d42',
        900 => '#0b3f37',
        950 => '#05241f',
    ];

    public const GRAY = [
        50 => '#f7f9f8',   // --canvas
        100 => '#eef3f1',
        200 => '#dfe7e3',  // --line
        300 => '#c6d2cd',
        400 => '#9aa8a3',
        500 => '#6d7b77',  // --muted
        600 => '#52605c',
        700 => '#3c4a46',
        800 => '#26332f',
        900 => '#172521',  // --ink
        950 => '#0c1714',
    ];

    public static function primary(): array
    {
        return self::oklch(self::PRIMARY);
    }

    public static function gray(): array
    {
        return self::oklch(self::GRAY);
    }

    /** @param array<int, string> $palette */
    private static function oklch(array $palette): array
    {
        return array_map(Color::convertToOklch(...), $palette);
    }
}
