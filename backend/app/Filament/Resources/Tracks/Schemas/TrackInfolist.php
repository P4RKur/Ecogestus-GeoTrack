<?php

namespace App\Filament\Resources\Tracks\Schemas;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Track;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TrackInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $kmh = fn ($state) => number_format((float) $state, 1, ',', '.').' km/h';
        $dur = fn ($state) => Track::formatDuration((int) $state);

        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 2, 'md' => 4, 'xl' => 7])->schema([
                        TextEntry::make('user.name')->label('Técnico'),
                        TextEntry::make('project.name')->label('Projeto')
                            ->url(fn (Track $t) => ProjectResource::getUrl('view', ['record' => $t->project])),
                        TextEntry::make('started_at')->label('Início')->dateTime('d/m/Y H:i'),
                        TextEntry::make('duration_s')->label('Duração')->formatStateUsing($dur),
                        TextEntry::make('distance_m')->label('Distância')->weight('bold')
                            ->formatStateUsing(fn ($state) => Track::formatDistance((float) $state)),
                        // Distância ÷ tempo em movimento: as paragens não baixam a média.
                        TextEntry::make('avg_moving_speed_kmh')->label('Velocidade média do percurso em movimento')->formatStateUsing($kmh)
                            ->columnSpan(['default' => 2, 'md' => 2]),
                        TextEntry::make('moving_s')->label('Em movimento')->formatStateUsing($dur),
                        TextEntry::make('stopped_s')->label('Parado')->formatStateUsing($dur),
                        TextEntry::make('stops')->label('Paragens'),
                        TextEntry::make('ended_at')->label('Fim')->dateTime('d/m/Y H:i'),
                        TextEntry::make('points_count')->label('Pontos GPS'),
                    ]),
                ]),
            Section::make('Rota')
                ->columnSpanFull()
                ->schema([ViewEntry::make('map')->hiddenLabel()->view('filament.components.track-map')]),
            Section::make('Movimento e paragens')
                ->columnSpanFull()
                ->schema([ViewEntry::make('timeline')->hiddenLabel()->view('filament.components.track-timeline')]),
        ]);
    }
}
