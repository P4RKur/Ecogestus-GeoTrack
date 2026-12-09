<?php

namespace App\Filament\Support;

use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * "Ativos hoje" (fase 5): quem sincronizou hoje, no fuso de Portugal. Não é presença "online":
 * a app só fala com o servidor quando sincroniza (users.last_seen_at).
 */
class LastSeen
{
    public static function startOfToday(): Carbon
    {
        return now(config('geotrack.display_timezone'))->startOfDay();
    }

    public static function isToday(?Carbon $at): bool
    {
        return $at !== null && $at->greaterThanOrEqualTo(self::startOfToday());
    }

    /** Técnicos ativos (conta ligada) que sincronizaram hoje. */
    public static function activeTodayQuery(): Builder
    {
        return User::query()->where('is_active', true)->where('last_seen_at', '>=', self::startOfToday());
    }

    public static function label(?Carbon $at): ?string
    {
        if ($at === null) {
            return null;
        }

        return self::isToday($at)
            ? 'Hoje, '.$at->timezone(config('geotrack.display_timezone'))->format('H:i')
            : $at->diffForHumans();
    }

    public static function column(string $name = 'last_seen_at'): TextColumn
    {
        return TextColumn::make($name)
            ->label('Última sincronização')
            ->formatStateUsing(fn ($state) => self::label($state ? Carbon::parse($state) : null))
            ->badge()
            ->color(fn ($state) => self::isToday($state ? Carbon::parse($state) : null) ? 'success' : 'gray')
            ->tooltip(fn ($state) => self::isToday($state ? Carbon::parse($state) : null) ? 'Ativo hoje: sincronizou hoje' : null)
            ->placeholder('Nunca');
    }
}
