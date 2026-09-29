<?php

namespace App\Filament\Support;

use App\Models\Project;
use App\Models\User;
use App\Services\Export\ExportRequest;
use App\Services\Export\RecordsExporter;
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
            ->modalSubmitActionLabel('Descarregar')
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

                $file = app(RecordsExporter::class)->export(new ExportRequest(
                    projects: $projects,
                    format: $data['format'],
                    from: filled($data['from'] ?? null) ? Carbon::parse($data['from']) : null,
                    until: filled($data['until'] ?? null) ? Carbon::parse($data['until']) : null,
                    userId: $data['user_id'] ?? null,
                    labels: (bool) ($data['labels'] ?? true),
                ), auth()->user());

                Notification::make()->success()
                    ->title(number_format($file['count'], 0, ',', '.').' registos exportados.')
                    ->send();

                return response()->download($file['path'], $file['name'])->deleteFileAfterSend();
            });
    }
}
