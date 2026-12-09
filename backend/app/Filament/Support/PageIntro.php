<?php

namespace App\Filament\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Cabeçalho das páginas como no Figma: uma linha pequena por cima do título ("eyebrow") e uma descrição.
 * A página define `protected static string $eyebrow` e, se quiser, `protected static ?string $intro`.
 */
trait PageIntro
{
    public function getHeading(): string|Htmlable
    {
        return $this->introHeading((string) parent::getHeading());
    }

    public function getSubheading(): ?string
    {
        return (property_exists(static::class, 'intro') ? static::$intro : null) ?? parent::getSubheading();
    }

    /** Nas listagens o trilho ("Registos > Listagem") só repete o título; as fichas mantêm-no. */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    protected function introHeading(string $title): Htmlable
    {
        return new HtmlString('<span class="geo-eyebrow">'.e(static::$eyebrow).'</span>'.e($title));
    }
}
