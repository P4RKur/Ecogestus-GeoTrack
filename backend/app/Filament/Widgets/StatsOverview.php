<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Record;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Dashboard global (ponto 18). */
class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $fmt = fn (int $n) => number_format($n, 0, ',', '.');
        $today = Record::whereDate('created_at', today())->count();
        $conflicts = Record::where('has_conflict', true)->count();

        return [
            Stat::make('Projetos ativos', Project::notArchived()->where('status', ProjectStatus::Active)->count())
                ->icon('heroicon-o-folder'),
            Stat::make('Registos', $fmt(Record::count()))
                ->description($today ? "+{$fmt($today)} hoje" : 'nenhum hoje')
                ->icon('heroicon-o-map-pin'),
            Stat::make('Fotografias', $fmt(Photo::whereNotNull('uploaded_at')->count()))
                ->icon('heroicon-o-photo'),
            Stat::make('Técnicos ativos', User::where('role', UserRole::Technician)->where('is_active', true)
                ->where('last_seen_at', '>=', now()->subDays(7))->count())
                ->description('sincronizaram nos últimos 7 dias')
                ->icon('heroicon-o-user-group'),
            ...($conflicts ? [Stat::make('Conflitos por resolver', $conflicts)->color('warning')->icon('heroicon-o-exclamation-triangle')] : []),
        ];
    }
}
