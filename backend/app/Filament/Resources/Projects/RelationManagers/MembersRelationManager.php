<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\ProjectRole;
use App\Services\Audit\AuditLogger;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Quem tem acesso ao projeto (ponto 8). Um técnico só vê na app os projetos onde está. */
class MembersRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'members';

    protected static ?string $title = 'Equipa';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-user-group';

    private static function roleSelect(): Select
    {
        return Select::make('role')
            ->label('Papel no projeto')
            ->options(collect(ProjectRole::cases())->mapWithKeys(fn (ProjectRole $r) => [$r->value => $r->label()]))
            ->default(ProjectRole::Technician->value)
            ->helperText('Gestor: edita registos de toda a equipa. Consulta: só vê.')
            ->required();
    }

    /** O papel do utilizador neste projeto, lido da tabela intermédia. */
    private static function projectRole(Model $record): ?ProjectRole
    {
        $role = $record->pivot?->role ?? $record->getAttribute('pivot_role');

        return $role instanceof ProjectRole ? $role : ProjectRole::tryFrom((string) $role);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([self::roleSelect()]);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->label('Email')->searchable(),
                // Papel NO PROJETO (tabela intermédia). Não ler 'role' direto: é também o perfil da conta
                // (users.role = admin/technician) e um administrador na equipa partia esta coluna.
                TextColumn::make('project_role')->label('Papel no projeto')->badge()
                    ->state(fn (Model $record) => self::projectRole($record)?->label()),
                TextColumn::make('last_seen_at')->label('Última sincronização')->since()->placeholder('Nunca'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Adicionar à equipa')
                    ->preloadRecordSelect()
                    ->multiple()
                    ->recordSelectOptionsQuery(fn (Builder $query) => $query->where('is_active', true)->orderBy('name'))
                    ->schema(fn (AttachAction $action) => [$action->getRecordSelect()->label('Utilizadores'), self::roleSelect()])
                    ->after(fn (array $data) => AuditLogger::log('project.members_added', $this->getOwnerRecord(),
                        changes: ['users' => (array) $data['recordId'], 'role' => $data['role']])),
            ])
            ->recordActions([
                EditAction::make()->label('Papel')
                    ->fillForm(fn (Model $record) => ['role' => self::projectRole($record)?->value])
                    ->using(function (Model $record, array $data) {
                        $this->getOwnerRecord()->members()->updateExistingPivot($record->getKey(), ['role' => $data['role']]);

                        return $record;
                    }),
                DetachAction::make()
                    ->label('Remover')
                    ->modalDescription('O projeto deixa de aparecer na app deste utilizador (depois de sincronizar os registos que tiver pendentes).')
                    ->after(fn (Model $record) => AuditLogger::log('project.member_removed', $this->getOwnerRecord(),
                        changes: ['user' => $record->id])),
            ])
            ->emptyStateHeading('Sem equipa')
            ->emptyStateDescription('Adicione os técnicos que vão recolher dados neste projeto.');
    }
}
