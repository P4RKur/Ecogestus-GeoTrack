<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Tables\Columns\Layout\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Projetos em cartões, como no protótipo Figma. As colunas dentro do cartão não se desenham (o cartão tem a sua
 * vista), mas continuam a dar a pesquisa e a ordenação da tabela.
 */
class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                View::make('filament.tables.project-card')->components([
                    TextColumn::make('name')->label('Nome')->searchable(['name', 'client', 'municipality', 'location'])->sortable(),
                    TextColumn::make('records_count')->label('Registos')->sortable(),
                    TextColumn::make('photos_count')->label('Fotografias')->sortable(),
                    TextColumn::make('start_date')->label('Início')->sortable(),
                    TextColumn::make('created_at')->label('Criação')->sortable(),
                ]),
            ])
            ->contentGrid(['md' => 2, 'xl' => 3])
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Project $p) => ProjectResource::getUrl('view', ['record' => $p]))
            ->paginationPageOptions([12, 24, 48])
            ->emptyStateHeading('Ainda não há projetos')
            ->emptyStateDescription('Crie o primeiro projeto de trabalho de campo.');
    }
}
