<?php

namespace App\Filament\Resources\Records\Pages;

use App\Exceptions\ProjectRuleException;
use App\Filament\Resources\Records\RecordResource;
use App\Filament\Support\SchemaFormBuilder;
use App\Models\Record;
use App\Models\RecordRevision;
use App\Services\Records\RecordEditor;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord as BaseViewRecord;

class ViewRecord extends BaseViewRecord
{
    protected static string $resource = RecordResource::class;

    public function getTitle(): string
    {
        return $this->record->code ?? 'Registo';
    }

    protected function getHeaderActions(): array
    {
        /** @var Record $record */
        $record = $this->record;

        return [
            Action::make('resolveConflict')
                ->label('Resolver conflito')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->visible(fn () => $this->record->has_conflict)
                ->modalHeading('Resolver conflito')
                ->modalDescription('A alteração proposta pelo técnico foi feita sobre uma versão antiga deste registo.')
                ->schema(fn () => [
                    Select::make('revision_id')
                        ->label('Alteração proposta')
                        ->options($this->record->pendingConflicts()->with('user')->get()->mapWithKeys(fn (RecordRevision $c) => [
                            $c->id => ($c->user?->name ?? '—').' · '.$c->created_at->format('d/m/Y H:i'),
                        ]))
                        ->default($this->record->pendingConflicts()->value('id'))
                        ->required(),
                    Radio::make('accept')
                        ->label('Decisão')
                        ->options([
                            'accept' => 'Aceitar a proposta do técnico (substitui os dados atuais)',
                            'reject' => 'Manter os dados atuais (rejeitar a proposta)',
                        ])
                        ->required(),
                ])
                ->action(function (array $data) {
                    $this->attempt(fn () => app(RecordEditor::class)->resolveConflict(
                        RecordRevision::findOrFail($data['revision_id']),
                        $data['accept'] === 'accept',
                        auth()->user(),
                    ), 'Conflito resolvido.');
                }),

            Action::make('editAnswers')
                ->label('Editar respostas')
                ->icon('heroicon-o-pencil-square')
                ->visible(fn () => ! $this->record->trashed() && $this->record->formVersion !== null)
                ->modalHeading('Editar respostas')
                ->modalDescription('A alteração chega ao telemóvel do técnico na próxima sincronização e fica no histórico.')
                ->modalWidth('4xl')
                ->fillForm(fn () => [
                    'answers' => SchemaFormBuilder::toFormState($this->record->formVersion, $this->record->form_data ?? []),
                    // versão que o admin está a ver; se mudar até guardar, a gravação é recusada
                    'base_version' => $this->record->version,
                ])
                ->schema(fn () => [
                    Hidden::make('base_version'),
                    ...SchemaFormBuilder::sections($this->record->formVersion),
                ])
                ->action(function (array $data) {
                    $answers = SchemaFormBuilder::normalize($this->record->formVersion, $data['answers'] ?? []);
                    $this->attempt(fn () => app(RecordEditor::class)->updateAnswers(
                        $this->record, $answers, auth()->user(), (int) ($data['base_version'] ?? $this->record->version),
                    ), 'Respostas atualizadas.');
                }),
        ];
    }

    private function attempt(callable $fn, string $success): void
    {
        try {
            $fn();
            Notification::make()->success()->title($success)->send();
            $this->redirect(RecordResource::getUrl('view', ['record' => $this->record]));
        } catch (ProjectRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
