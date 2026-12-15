<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Projects\Schemas\ProjectForm;
use App\Models\Project;
use App\Models\User;
use App\Services\Forms\FormTemplates;
use App\Services\Projects\ProjectManager;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\CreateRecord\Concerns\HasWizard;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard\Step;
use Illuminate\Database\Eloquent\Model;

/**
 * Assistente "Novo projeto" (docs/FORMULARIOS.md §1):
 * 1. Dados → 2. Base do formulário → 3. Equipa. O projeto fica em rascunho;
 * as perguntas ajustam-se no separador Formulário e depois ativa-se.
 */
class CreateProject extends CreateRecord
{
    use HasWizard;

    protected static string $resource = ProjectResource::class;

    protected static ?string $title = 'Novo projeto';

    protected function getSteps(): array
    {
        return [
            Step::make('Dados do projeto')
                ->icon('heroicon-o-identification')
                ->schema(ProjectForm::dataSections()),

            Step::make('Formulário')
                ->icon('heroicon-o-clipboard-document-list')
                ->description('Ponto de partida das perguntas')
                ->schema([
                    Radio::make('form_source')
                        ->label('Começar a partir de')
                        ->options(FormTemplates::options() + ['copy' => 'Copiar de outro projeto'])
                        ->default('contentores')
                        ->required()
                        ->live(),
                    Select::make('copy_from')
                        ->label('Projeto a copiar')
                        ->options(fn () => Project::query()->orderByDesc('created_at')->pluck('name', 'id'))
                        ->searchable()
                        ->required(fn (Get $get) => $get('form_source') === 'copy')
                        ->visible(fn (Get $get) => $get('form_source') === 'copy'),
                    Text::make('A seguir pode acrescentar, alterar ou remover perguntas no separador "Formulário" do projeto. '
                        .'O formulário só fica bloqueado quando ativar o projeto.'),
                ]),

            Step::make('Formulário do percurso')
                ->icon('heroicon-o-map-pin')
                ->description('Opcional')
                ->schema([
                    Radio::make('track_form_source')
                        ->label('Perguntas ao iniciar um percurso')
                        ->options(FormTemplates::trackOptions() + ['copy' => 'Copiar de outro projeto'])
                        ->default('none')
                        ->required()
                        ->live(),
                    Select::make('track_copy_from')
                        ->label('Projeto a copiar')
                        ->options(fn () => Project::query()->whereHas('trackFormFields')->orderByDesc('created_at')->pluck('name', 'id'))
                        ->searchable()
                        ->required(fn (Get $get) => $get('track_form_source') === 'copy')
                        ->visible(fn (Get $get) => $get('track_form_source') === 'copy'),
                    Text::make('Na app, o técnico responde a estas perguntas ao carregar em "Finalizar" o percurso; até responder às obrigatórias, o percurso continua a gravar. '
                        .'Pode criar ou alterar o formulário do percurso mais tarde, no separador "Formulário do percurso" do projeto.'),
                ]),

            Step::make('Equipa')
                ->icon('heroicon-o-user-group')
                ->schema([
                    Select::make('technician_ids')
                        ->label('Técnicos')
                        ->helperText('Só estes técnicos veem o projeto na app. Pode alterar depois.')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->options(fn () => User::query()
                            ->where('role', UserRole::Technician)
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')),
                ]),
        ];
    }

    protected function handleRecordCreation(array $data): Model
    {
        $source = $data['form_source'] ?? 'blank';
        $copyFrom = $source === 'copy' ? Project::find($data['copy_from'] ?? null) : null;
        $technicians = $data['technician_ids'] ?? [];
        $trackSource = $data['track_form_source'] ?? 'none';
        $trackCopyFrom = $trackSource === 'copy' ? Project::find($data['track_copy_from'] ?? null) : null;

        unset($data['form_source'], $data['copy_from'], $data['technician_ids'], $data['track_form_source'], $data['track_copy_from']);

        return app(ProjectManager::class)->create($data, auth()->user(), $source, $copyFrom, $technicians, $trackSource, $trackCopyFrom);
    }

    protected function getRedirectUrl(): string
    {
        return ProjectResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Projeto criado em rascunho. Reveja as perguntas e ative quando estiver pronto.';
    }
}
