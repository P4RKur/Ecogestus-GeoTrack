<?php

namespace App\Filament\Resources\Tracks\Tables;

use App\Filament\Resources\Tracks\TrackResource;
use App\Filament\Support\Person;
use App\Models\Track;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TracksTable
{
    public static function configure(Table $table, bool $withProject = true): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['project:id,name', 'user:id,name,initials']))
            ->columns(array_values(array_filter([
                TextColumn::make('started_at')->label('Início')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Técnico')->sortable()
                    ->formatStateUsing(fn (Track $t) => Person::chip($t->user))->html(),
                $withProject ? TextColumn::make('project.name')->label('Projeto')->limit(28)->sortable()->toggleable() : null,
                TextColumn::make('duration_s')->label('Duração')->sortable()
                    ->formatStateUsing(fn ($state) => Track::formatDuration((int) $state)),
                TextColumn::make('distance_m')->label('Distância')->sortable()
                    ->formatStateUsing(fn ($state) => Track::formatDistance((float) $state)),
                TextColumn::make('avg_moving_speed_kmh')->label('Vel. média')->tooltip('Velocidade média em movimento')->sortable()
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 1, ',', '.').' km/h'),
                TextColumn::make('moving_s')->label('Em movimento')->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn ($state) => Track::formatDuration((int) $state)),
                TextColumn::make('stopped_s')->label('Parado')->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn ($state) => Track::formatDuration((int) $state)),
                TextColumn::make('stops')->label('Paragens')->alignCenter(),
            ])))
            ->defaultSort('started_at', 'desc')
            ->filters(array_values(array_filter([
                $withProject ? SelectFilter::make('project')->label('Projeto')->relationship('project', 'name')->searchable()->preload() : null,
                SelectFilter::make('user')->label('Técnico')->relationship('user', 'name')->searchable()->preload(),
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label('De')->native(false),
                        DatePicker::make('until')->label('Até')->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('started_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('started_at', '<=', $d))),
            ])))
            ->recordActions([ViewAction::make()->iconButton()->icon('heroicon-o-eye')])
            ->recordUrl(fn (Track $t) => TrackResource::getUrl('view', ['record' => $t]))
            ->emptyStateHeading('Sem percursos')
            ->emptyStateDescription('Os percursos aparecem aqui quando os técnicos os finalizam e sincronizam.');
    }
}
