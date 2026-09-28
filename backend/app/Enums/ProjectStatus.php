<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Active => 'Ativo',
            self::Paused => 'Em pausa',
            self::Completed => 'Concluído',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Active => 'success',
            self::Paused => 'warning',
            self::Completed => 'info',
        };
    }

    /** Visível na app móvel dos técnicos. */
    public function visibleToTechnicians(): bool
    {
        return $this !== self::Draft;
    }
}
