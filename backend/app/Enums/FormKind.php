<?php

namespace App\Enums;

/**
 * Formulários de um projeto: o do registo (obrigatório) e o do percurso (opcional, preenchido ao
 * iniciar um percurso). Ambos seguem as mesmas regras de publicação e bloqueio (docs/FORMULARIOS.md).
 */
enum FormKind: string
{
    case Record = 'record';
    case Track = 'track';

    public function label(): string
    {
        return match ($this) {
            self::Record => 'Formulário',
            self::Track => 'Formulário do percurso',
        };
    }

    /** "o formulário" / "o formulário do percurso", para frases. */
    public function noun(): string
    {
        return match ($this) {
            self::Record => 'o formulário',
            self::Track => 'o formulário do percurso',
        };
    }

    /** Coluna de projects com a versão atual. */
    public function currentColumn(): string
    {
        return match ($this) {
            self::Record => 'current_form_version_id',
            self::Track => 'current_track_form_version_id',
        };
    }

    /** Coluna de projects que marca a exceção ao bloqueio (desbloqueado para nova versão). */
    public function unlockedColumn(): string
    {
        return match ($this) {
            self::Record => 'form_unlocked_at',
            self::Track => 'track_form_unlocked_at',
        };
    }
}
