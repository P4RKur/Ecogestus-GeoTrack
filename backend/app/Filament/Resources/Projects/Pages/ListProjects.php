<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Project;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProjects extends ListRecords
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Operação';

    protected static ?string $intro = 'Planeie, acompanhe e organize as campanhas de recolha.';

    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Novo projeto')];
    }

    /** Ponto 30: Projetos → Ativos / Concluídos / Arquivados. */
    public function getTabs(): array
    {
        $count = fn (callable $scope) => $scope(Project::query())->count();

        $active = fn (Builder $query) => $query->notArchived()->whereIn('status', [ProjectStatus::Active, ProjectStatus::Paused]);
        $draft = fn (Builder $query) => $query->notArchived()->where('status', ProjectStatus::Draft);
        $done = fn (Builder $query) => $query->notArchived()->where('status', ProjectStatus::Completed);
        $archived = fn (Builder $query) => $query->whereNotNull('archived_at');

        return [
            'ativos' => Tab::make('Ativos')->modifyQueryUsing($active)->badge($count($active)),
            'rascunho' => Tab::make('Rascunho')->modifyQueryUsing($draft)->badge($count($draft)),
            'concluidos' => Tab::make('Concluídos')->modifyQueryUsing($done),
            'arquivados' => Tab::make('Arquivados')->modifyQueryUsing($archived),
        ];
    }
}
