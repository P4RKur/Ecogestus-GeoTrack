<?php

namespace App\Filament\Support;

use App\Jobs\RunDataExport;
use App\Models\DataExport;
use App\Models\Project;
use App\Models\User;
use App\Services\Export\ExportRequest;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;

/**
 * "Exportar" — usada na página do projeto (projeto fixo) e na página Exportações
 * (um, vários ou todos os projetos). Ponto 21: a exportação respeita sempre o projeto
 * selecionado; ponto 22: vários projetos só quando o administrador os escolhe explicitamente.
 */
class ExportAction
{
    public static function make(?Project $project = null): Action
    {
        return Action::make('export')
            ->label('Exportar')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->modalHeading($project ? 'Exportar — '.$project->name : 'Exportar registos')
            ->modalDescription($project
                ? 'Só os registos deste projeto.'
                : 'Com vários projetos, o ficheiro inclui as colunas project_id e project_name.')
            ->modalSubmitActionLabel('Exportar')
            ->schema([
                ...($project ? [] : [
                    Toggle::make('all_projects')->label('Exportar todos os projetos')->live(),
                    Select::make('project_ids')
                        ->label('Projetos')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => Project::query()->orderByRaw('archived_at is not null')->orderBy('name')->pluck('name', 'id'))
                        ->required(fn (Get $get) => ! $get('all_projects'))
                        ->hidden(fn (Get $get) => (bool) $get('all_projects')),
                ]),
                Radio::make('format')
                    ->label('Formato')
                    ->options(ExportRequest::FORMATS)
                    ->descriptions([
                        'xlsx' => 'Folhas: Registos, Fotografias e Perguntas (dicionário).',
                        'csv' => 'Uma linha por registo; separador ";" (abre no Excel em português).',
                        'geojson' => 'Pontos com as respostas, para QGIS/ArcGIS (só registos com localização).',
                    ])
                    ->default('xlsx')
                    ->required(),
                Grid::make(2)->schema([
                    DatePicker::make('from')->label('Recolhidos desde')->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('until')->label('Até')->native(false)->displayFormat('d/m/Y')->afterOrEqual('from'),
                ]),
                Select::make('user_id')
                    ->label('Técnico')
                    ->placeholder('Todos')
                    ->options(fn () => $project
                        ? $project->records()->join('users', 'users.id', '=', 'records.user_id')->distinct()->pluck('users.name', 'users.id')
                        : User::query()->orderBy('name')->pluck('name', 'id'))
                    ->searchable(),
                Toggle::make('labels')
                    ->label('Respostas em texto legível')
                    ->helperText('Desligado: códigos internos (ex: "via_publica", 1/0) — útil para análise estatística.')
                    ->default(true),
            ])
            ->action(function (array $data) use ($project) {
                $projects = match (true) {
                    $project !== null => collect([$project]),
                    (bool) ($data['all_projects'] ?? false) => Project::query()->orderBy('name')->get(),
                    default => Project::whereIn('id', $data['project_ids'] ?? [])->orderBy('name')->get(),
                };

                if ($projects->isEmpty()) {
                    Notification::make()->warning()->title('Escolha pelo menos um projeto.')->send();

                    return null;
                }

                // Fase 5: o ficheiro é gerado em segundo plano (worker); quando estiver pronto aparece
                // no sino e em Exportações › Exportações recentes, com "Descarregar".
                $export = DataExport::create([
                    'user_id' => auth()->id(),
                    'format' => $data['format'],
                    'label' => $projects->count() === 1 ? $projects->first()->name : $projects->count().' projetos',
                    'params' => [
                        'project_ids' => $projects->pluck('id')->all(),
                        'from' => filled($data['from'] ?? null) ? Carbon::parse($data['from'])->toDateString() : null,
                        'until' => filled($data['until'] ?? null) ? Carbon::parse($data['until'])->toDateString() : null,
                        'user_id' => $data['user_id'] ?? null,
                        'labels' => (bool) ($data['labels'] ?? true),
                    ],
                ]);

                RunDataExport::dispatch($export);

                Notification::make()->success()
                    ->title('Exportação adicionada à fila')
                    ->body('Avisamos no sino quando o ficheiro estiver pronto. Pode continuar a trabalhar.')
                    ->actions([
                        Action::make('open')->label('Ver exportações')->url(route('filament.admin.pages.exportacoes')),
                    ])
                    ->send();

                return null;
            });
    }
}
