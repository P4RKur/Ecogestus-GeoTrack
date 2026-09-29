<?php

namespace App\Filament\Resources\Records\Tables;

use App\Filament\Resources\Records\RecordResource;
use App\Filament\Support\AnswersFilter;
use App\Models\Project;
use App\Models\Record;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecordsTable
{
    public static function configure(Table $table, bool $withProject = true, ?Project $project = null): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['project:id,uuid,name,code_prefix', 'user:id,name'])
                ->withCount('photos'))
            ->columns(array_values(array_filter([
                TextColumn::make('code')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->placeholder('—'),
                $withProject ? TextColumn::make('project.name')->label('Projeto')->sortable()->limit(30)->tooltip(fn (Record $r) => $r->project->name) : null,
                TextColumn::make('title')
                    ->label('Local')
                    ->state(fn (Record $r) => self::title($r))
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($w) => $w
                        ->whereRaw("form_data->>'estabelecimento' ilike ?", ["%{$search}%"])
                        ->orWhereRaw("form_data->>'horeca_nome' ilike ?", ["%{$search}%"])
                        ->orWhereRaw("form_data->>'localidade' ilike ?", ["%{$search}%"])
                        ->orWhereRaw("form_data->>'codigo_contentor' ilike ?", ["%{$search}%"]))),
                TextColumn::make('user.name')->label('Técnico')->sortable(),
                TextColumn::make('client_created_at')->label('Data')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('photos_count')->label('Fotos')->alignCenter(),
                TextColumn::make('gps_accuracy')->label('GPS')
                    ->formatStateUsing(fn ($state, Record $r) => $state === null ? '—' : '±'.round($state).' m'.($r->location_source === 'manual' ? ' (manual)' : ''))
                    ->color(fn ($state) => match (true) {
                        $state === null => 'gray',
                        $state <= 10 => 'success',
                        $state <= 25 => 'warning',
                        default => 'danger',
                    })
                    ->toggleable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'draft' ? 'Rascunho' : 'Completo')
                    ->color(fn ($state) => $state === 'draft' ? 'gray' : 'success')
                    ->toggleable(),
                TextColumn::make('has_conflict')->label('Conflito')
                    ->badge()
                    ->color('warning')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->formatStateUsing(fn ($state) => $state ? 'Por resolver' : null)
                    ->placeholder(''),
            ])))
            ->defaultSort('client_created_at', 'desc')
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
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('client_created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('client_created_at', '<=', $d))),
                TernaryFilter::make('has_conflict')->label('Com conflito'),
                SelectFilter::make('status')->label('Estado')->options(['complete' => 'Completo', 'draft' => 'Rascunho']),
                TrashedFilter::make()->label('Apagados'),
                AnswersFilter::make($project),
            ])))
            ->filtersFormColumns(2)
            ->filtersFormWidth('3xl')
            ->recordActions([ViewAction::make()])
            ->recordUrl(fn (Record $r) => RecordResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('Sem registos')
            ->emptyStateDescription('Os registos aparecem aqui quando os técnicos sincronizam.');
    }

    public static function title(Record $r): string
    {
        foreach (['estabelecimento', 'horeca_nome', 'localidade', 'freguesia'] as $k) {
            if (filled($r->form_data[$k] ?? null)) {
                return (string) $r->form_data[$k];
            }
        }

        return '—';
    }
}
