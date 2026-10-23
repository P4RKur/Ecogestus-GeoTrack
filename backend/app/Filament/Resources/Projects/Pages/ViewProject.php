<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\FormKind;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Exceptions\ProjectRuleException;
use App\Filament\Pages\ProjectMap;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\ExportAction;
use App\Models\Project;
use App\Models\User;
use App\Services\Projects\ProjectManager;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/** Página central do projeto: resumo + separadores Formulário / Equipa / Registos. */
class ViewProject extends ViewRecord
{
    protected static string $resource = ProjectResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    private function manager(): ProjectManager
    {
        return app(ProjectManager::class);
    }

    /** Executa uma regra de negócio e mostra o resultado ao administrador. */
    private function run(Closure $fn, string $success): void
    {
        try {
            $fn();
            Notification::make()->success()->title($success)->send();
            // Recarrega a página: os separadores (Formulário, Equipa) dependem do novo estado.
            $this->redirect(ProjectResource::getUrl('view', ['record' => $this->record]));
        } catch (ProjectRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    protected function getHeaderActions(): array
    {
        /** @var Project $p */
        $p = $this->record;
        $user = auth()->user();
        $m = $this->manager();

        return [
            Action::make('activate')
                ->label($p->status === ProjectStatus::Paused ? 'Retomar' : 'Ativar projeto')
                ->icon('heroicon-o-play')
                ->color('success')
                ->visible(fn () => in_array($this->record->status, [ProjectStatus::Draft, ProjectStatus::Paused], true) && ! $this->record->isArchived())
                ->requiresConfirmation()
                ->modalHeading('Ativar projeto')
                ->modalDescription(fn () => $this->record->status === ProjectStatus::Draft
                    ? 'O formulário será publicado (versão 1) e fica bloqueado. O projeto passa a aparecer na app dos técnicos da equipa.'
                    : 'Os técnicos voltam a poder criar registos.')
                ->action(fn () => $this->run(fn () => $m->activate($this->record, $user), 'Projeto ativo.')),

            Action::make('publishVersion')
                ->label('Publicar nova versão')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->visible(fn () => $m->canPublish($this->record, $user))
                ->modalHeading('Publicar nova versão do formulário')
                ->modalDescription('Os telemóveis recebem a nova versão na próxima sincronização. Os registos já feitos mantêm as perguntas com que foram preenchidos.')
                ->schema([
                    Textarea::make('reason')->label('Motivo da alteração')->required()->rows(3)
                        ->placeholder('Ex: faltava registar o número de série do contentor'),
                ])
                ->action(fn (array $data) => $this->run(
                    fn () => $m->publishNewVersion($this->record, $user, $data['reason']),
                    'Nova versão publicada e formulário bloqueado.',
                )),

            Action::make('unlockForm')
                ->label('Desbloquear formulário')
                ->icon('heroicon-o-lock-open')
                ->color('gray')
                ->visible(fn () => $m->canUnlockForm($this->record, $user))
                ->requiresConfirmation()
                ->modalHeading('Desbloquear o formulário?')
                ->modalDescription('Exceção ao bloqueio: pode acrescentar perguntas e opções, mudar textos e ocultar perguntas. '
                    .'Não pode mudar o tipo nem apagar perguntas já publicadas. Fica registado na auditoria.')
                ->action(fn () => $this->run(fn () => $m->unlockForm($this->record, $user), 'Formulário desbloqueado.')),

            // Formulário do percurso: publicar (primeira vez num projeto ativo, ou depois de desbloquear)
            Action::make('publishTrackForm')
                ->label(fn () => $this->record->current_track_form_version_id ? 'Publicar formulário do percurso' : 'Publicar formulário do percurso (v1)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('warning')
                ->visible(fn () => $m->canPublish($this->record, $user, FormKind::Track))
                ->modalHeading('Publicar o formulário do percurso')
                ->modalDescription('Os telemóveis recebem-no na próxima sincronização e passam a pedi-lo ao carregar em "Iniciar percurso". '
                    .'Os percursos já feitos não mudam.')
                ->schema([
                    Textarea::make('reason')->label('Motivo')->required()->rows(3)
                        ->default(fn () => $this->record->current_track_form_version_id ? null : 'Novo formulário do percurso')
                        ->placeholder('Ex: passar a registar a matrícula da viatura'),
                ])
                ->action(fn (array $data) => $this->run(
                    fn () => $m->publishNewVersion($this->record, $user, $data['reason'], FormKind::Track),
                    'Formulário do percurso publicado e bloqueado.',
                )),

            Action::make('map')
                ->label('Mapa')
                ->icon('heroicon-o-map')
                ->color('gray')
                ->url(fn () => ProjectMap::getUrl(['project' => $this->record->uuid])),

            ExportAction::make($p),

            EditAction::make()->label('Editar dados'),

            ActionGroup::make([
                Action::make('unlockTrackForm')
                    ->label('Desbloquear formulário do percurso')
                    ->icon('heroicon-o-lock-open')
                    ->visible(fn () => $m->canUnlockForm($this->record, $user, FormKind::Track))
                    ->requiresConfirmation()
                    ->modalHeading('Desbloquear o formulário do percurso?')
                    ->modalDescription('Exceção ao bloqueio, com as mesmas regras do formulário do registo. Fica registado na auditoria.')
                    ->action(fn () => $this->run(fn () => $m->unlockForm($this->record, $user, FormKind::Track), 'Formulário do percurso desbloqueado.')),
                Action::make('pause')
                    ->label('Pôr em pausa')
                    ->icon('heroicon-o-pause')
                    ->visible(fn () => $this->record->status === ProjectStatus::Active && ! $this->record->isArchived())
                    ->requiresConfirmation()
                    ->modalDescription('Os técnicos continuam a ver o projeto mas não podem criar registos novos.')
                    ->action(fn () => $this->run(fn () => $m->changeStatus($this->record, ProjectStatus::Paused, $user), 'Projeto em pausa.')),
                Action::make('complete')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-badge')
                    ->visible(fn () => in_array($this->record->status, [ProjectStatus::Active, ProjectStatus::Paused], true) && ! $this->record->isArchived())
                    ->requiresConfirmation()
                    ->action(fn () => $this->run(fn () => $m->changeStatus($this->record, ProjectStatus::Completed, $user), 'Projeto concluído.')),
                Action::make('archive')
                    ->label('Arquivar')
                    ->icon('heroicon-o-archive-box')
                    ->visible(fn () => ! $this->record->isArchived() && $this->record->status !== ProjectStatus::Draft)
                    ->requiresConfirmation()
                    ->modalDescription('Deixa de aparecer na lista principal e na app. Os dados ficam preservados e exportáveis; '
                        .'registos feitos offline antes do arquivo continuam a ser aceites.')
                    ->action(fn () => $this->run(fn () => $m->archive($this->record, $user), 'Projeto arquivado.')),
                Action::make('unarchive')
                    ->label('Desarquivar')
                    ->icon('heroicon-o-archive-box-arrow-down')
                    ->visible(fn () => $this->record->isArchived())
                    ->action(fn () => $this->run(fn () => $m->unarchive($this->record, $user), 'Projeto desarquivado.')),
                Action::make('duplicate')
                    ->label('Duplicar projeto')
                    ->icon('heroicon-o-document-duplicate')
                    ->requiresConfirmation()
                    ->modalDescription('Copia os dados, as definições e o formulário. Não copia registos nem fotografias.')
                    ->action(function () use ($m, $user) {
                        $copy = $m->duplicate($this->record, $user);
                        Notification::make()->success()->title('Projeto duplicado em rascunho.')->send();
                        $this->redirect(ProjectResource::getUrl('edit', ['record' => $copy]));
                    }),
                Action::make('transferOwner')
                    ->label('Transferir responsável')
                    ->icon('heroicon-o-user-circle')
                    ->schema([
                        Select::make('owner_id')
                            ->label('Novo responsável')
                            ->helperText('Só o responsável pode abrir exceções ao bloqueio do formulário.')
                            ->options(fn () => User::query()->where('role', UserRole::Admin)->where('is_active', true)
                                ->whereKeyNot($this->record->owner_id)->orderBy('name')->pluck('name', 'id'))
                            ->required(),
                    ])
                    ->action(fn (array $data) => $this->run(
                        fn () => $m->transferOwnership($this->record, User::findOrFail($data['owner_id']), $user),
                        'Responsável alterado.',
                    )),
            ])->label('Mais')->icon('heroicon-o-ellipsis-vertical')->button()->color('gray'),
        ];
    }
}
