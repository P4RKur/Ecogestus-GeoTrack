<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\FormKind;
use Filament\Tables\Table;

/**
 * Perguntas do formulário do percurso (opcional): a app mostra-as ao carregar em "Finalizar" o percurso
 * e só o termina depois de respondidas as obrigatórias (até lá continua a gravar). Mesmo editor e mesmas regras do
 * formulário do registo; sem perguntas, finaliza logo.
 */
class TrackFormFieldsRelationManager extends FormFieldsRelationManager
{
    protected static string $relationship = 'trackFormFields';

    protected static ?string $title = 'Formulário do percurso';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-map-pin';

    protected static FormKind $formKind = FormKind::Track;

    public function table(Table $table): Table
    {
        return parent::table($table)
            ->emptyStateHeading('Sem formulário do percurso')
            ->emptyStateDescription($this->isReadOnly()
                ? 'Os percursos deste projeto começam sem perguntas.'
                : 'Opcional. Se acrescentar perguntas, a app pede-as ao finalizar o percurso (ex.: matrícula da viatura, circuito).');
    }
}
