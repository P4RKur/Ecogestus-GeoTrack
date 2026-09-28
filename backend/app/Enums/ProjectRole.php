<?php

namespace App\Enums;

enum ProjectRole: string
{
    case Manager = 'manager';
    case Technician = 'technician';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Gestor',
            self::Technician => 'Técnico',
            self::Viewer => 'Consulta',
        };
    }

    public function canCollect(): bool
    {
        return $this !== self::Viewer;
    }
}
