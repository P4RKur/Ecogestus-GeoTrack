<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\ProjectMonogram;
use App\Models\Project;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** "Projetos em curso" do Figma (sem a coluna de progresso: não há meta de registos). */
class ActiveProjects extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Projetos em curso';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Project::query()
                ->notArchived()
                ->whereIn('status', [ProjectStatus::Active, ProjectStatus::Paused])
                ->withCount(['records', 'photos', 'members'])
                ->withMax('records', 'synced_at'))
            ->description('Acompanhamento do trabalho no terreno')
            ->columns([
                TextColumn::make('name')->label('Projeto')
                    ->formatStateUsing(fn (Project $p) => ProjectMonogram::withName($p))
                    ->html(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (ProjectStatus $state) => $state->label())
                    ->color(fn (ProjectStatus $state) => $state->color()),
                TextColumn::make('records_count')->label('Registos')->numeric(locale: 'pt')->weight('bold'),
                TextColumn::make('photos_count')->label('Fotografias')->numeric(locale: 'pt'),
                TextColumn::make('members_count')->label('Equipa')->suffix(' pessoas'),
                TextColumn::make('records_max_synced_at')->label('Último registo recebido')->since()->placeholder('—')->color('gray'),
            ])
            ->recordUrl(fn (Project $p) => ProjectResource::getUrl('view', ['record' => $p]))
            ->paginated(false)
            ->emptyStateHeading('Sem projetos ativos');
    }
}
