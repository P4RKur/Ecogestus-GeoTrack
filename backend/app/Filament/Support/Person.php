<?php

namespace App\Filament\Support;

use App\Models\User;
use Illuminate\Support\HtmlString;

/** Pessoa numa tabela, como no Figma: círculo com as iniciais + nome. */
final class Person
{
    public static function chip(?User $user): HtmlString|string
    {
        if (! $user) {
            return '—';
        }

        return new HtmlString(sprintf(
            '<span class="geo-person"><i>%s</i>%s</span>',
            e($user->resolvedInitials()), e($user->name),
        ));
    }
}
