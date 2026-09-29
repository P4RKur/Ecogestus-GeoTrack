<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Projeto')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (Project $p) => $p->location ?: $p->municipality),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (ProjectStatus $state) => $state->label())
                    ->color(fn (ProjectStatus $state) => $state->color()),
                TextColumn::make('records_count')->label('Registos')->numeric(locale: 'pt')->sortable(),
                TextColumn::make('photos_count')->label('Fotografias')->numeric(locale: 'pt')->sortable(),
                TextColumn::make('members_count')->label('Equipa')->sortable(),
                TextColumn::make('owner.name')->label('Responsável')->toggleable(),
                TextColumn::make('start_date')->label('Início')->date('d/m/Y')->sortable()->toggleable(),
                TextColumn::make('end_date')->label('Fim')->date('d/m/Y')->sortable()->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([ViewAction::make()])
            ->recordUrl(fn (Project $p) => \App\Filament\Resources\Projects\ProjectResource::getUrl('view', ['record' => $p]))
            ->emptyStateHeading('Ainda não há projetos')
            ->emptyStateDescription('Crie o primeiro projeto de trabalho de campo.');
    }
}
