<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Filament\Support\LastSeen;
use App\Models\Photo;
use App\Models\Project;
use App\Models\Record;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Cartões do painel (Figma "Visão geral"). As variações contam pelo dia da recolha no terreno
 * (client_created_at), não pelo dia em que o servidor recebeu o registo.
 */
class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 4];
    }

    protected function getStats(): array
    {
        $fmt = fn (int $n) => number_format($n, 0, ',', ' ');
        $tz = config('geotrack.display_timezone');
        $weekStart = now($tz)->subDays(6)->startOfDay();
        $monthStart = now($tz)->startOfMonth();

        $collected = fn () => Record::query()->where('client_created_at', '>=', $weekStart);
        $recordsWeek = $collected()->count();
        $photosWeek = Photo::whereNotNull('uploaded_at')->where('captured_at', '>=', $weekStart)->count();
        $projectsMonth = Project::notArchived()->where('created_at', '>=', $monthStart)->count();

        $trend = fn (int $n, string $when) => $n > 0 ? "+{$fmt($n)} {$when}" : "nenhum {$when}";

        return [
            Stat::make('Projetos ativos', Project::notArchived()->where('status', ProjectStatus::Active)->count())
                ->description($projectsMonth ? "+{$projectsMonth} criado(s) este mês" : 'nenhum novo este mês')
                ->descriptionIcon($projectsMonth ? 'heroicon-m-arrow-trending-up' : null)
                ->color($projectsMonth ? 'success' : 'gray')
                ->icon('heroicon-o-folder'),
            Stat::make('Registos', $fmt(Record::count()))
                ->description($trend($recordsWeek, 'nos últimos 7 dias'))
                ->descriptionIcon($recordsWeek ? 'heroicon-m-arrow-trending-up' : null)
                ->color($recordsWeek ? 'success' : 'gray')
                ->icon('heroicon-o-map-pin'),
            Stat::make('Fotografias', $fmt(Photo::whereNotNull('uploaded_at')->count()))
                ->description($trend($photosWeek, 'nos últimos 7 dias'))
                ->descriptionIcon($photosWeek ? 'heroicon-m-arrow-trending-up' : null)
                ->color($photosWeek ? 'success' : 'gray')
                ->icon('heroicon-o-camera'),
            Stat::make('Técnicos ativos', User::where('role', UserRole::Technician)->where('is_active', true)
                ->where('last_seen_at', '>=', now()->subDays(7))->count())
                ->description(($today = LastSeen::activeTodayQuery()->where('role', UserRole::Technician)->count())
                    .' ativos hoje · sincronizaram nos últimos 7 dias')
                ->color($today ? 'success' : 'gray')
                ->icon('heroicon-o-user-group'),
        ];
    }
}
