<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Support\LastSeen;
use App\Filament\Support\Person;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Equipa da EcoGestus (ponto 30: "Equipa"). */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Administração';

    protected static ?string $navigationLabel = 'Equipa';

    protected static ?string $slug = 'equipa';

    protected static ?string $modelLabel = 'utilizador';

    protected static ?string $pluralModelLabel = 'utilizadores';

    // pesquisa global (fase 5): abre a Equipa já filtrada por essa pessoa
    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $globalSearchSort = 3;

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        /** @var User $record */
        return array_filter([
            'Perfil' => $record->role?->label(),
            'Email' => $record->email,
            'Estado' => $record->is_active ? null : 'Desativado',
        ]);
    }

    public static function getGlobalSearchResultUrl(\Illuminate\Database\Eloquent\Model $record): ?string
    {
        return static::getUrl('index', ['tableSearch' => $record->email]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nome')->required()->maxLength(255),
            TextInput::make('email')->label('Email')->email()->required()->unique(ignoreRecord: true)
                ->dehydrateStateUsing(fn ($state) => mb_strtolower(trim($state))),
            Select::make('role')->label('Perfil')->required()->default(UserRole::Technician->value)
                ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => $r->label()]))
                ->disabled(fn (?User $record) => static::adminLock($record) !== null)
                ->helperText(fn (?User $record) => static::adminLock($record)),
            TextInput::make('initials')->label('Iniciais')->maxLength(4)
                ->helperText('Usadas nos códigos provisórios (ex: SV-CN-0007)'),
            TextInput::make('phone')->label('Telefone')->tel(),
            Toggle::make('is_active')->label('Ativo')->default(true)
                ->disabled(fn (?User $record) => static::adminLock($record) !== null)
                ->helperText(fn (?User $record) => static::adminLock($record) ?? 'Desativar corta o acesso na sincronização seguinte.'),
            TextInput::make('password')->label('Palavra-passe')->password()->revealable()
                ->minLength(8)
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->helperText(fn (string $operation) => $operation === 'edit' ? 'Deixe vazio para manter.' : null),
        ]);
    }

    /**
     * Perfil e "Ativo" bloqueados (devolve o motivo) para a própria conta e para o último administrador ativo:
     * ninguém fica de fora do painel por engano. Campo bloqueado não é gravado, o valor fica como está.
     */
    public static function adminLock(?User $record): ?string
    {
        if (! $record?->exists) {
            return null;
        }

        if ($record->is(auth()->user())) {
            return 'Não pode alterar o perfil nem desativar a sua própria conta.';
        }

        $lastAdmin = $record->isAdmin() && $record->is_active
            && ! User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->whereKeyNot($record->getKey())->exists();

        return $lastAdmin ? 'É o único administrador ativo: crie ou ative outro antes de alterar este.' : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('projects'))
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable()
                    ->formatStateUsing(fn (User $record) => Person::chip($record))->html(),
                TextColumn::make('email')->label('Email')->searchable(),
                TextColumn::make('role')->label('Perfil')->badge()
                    ->formatStateUsing(fn (UserRole $state) => $state->label())
                    ->color(fn (UserRole $state) => $state === UserRole::Admin ? 'primary' : 'gray'),
                TextColumn::make('projects_count')->label('Projetos'),
                LastSeen::column()->sortable(),
                IconColumn::make('is_active')->label('Ativo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Perfil')
                    ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $r) => [$r->value => $r->label()])),
                TernaryFilter::make('is_active')->label('Ativo'),
            ])
            ->recordActions([
                EditAction::make()
                    // nova palavra-passe dada por um administrador a OUTRA pessoa: termina as sessões
                    // dessa pessoa nas apps e obriga-a a definir a sua no login seguinte
                    ->mutateDataUsing(function (array $data, User $record) {
                        if (filled($data['password'] ?? null) && $record->isNot(auth()->user())) {
                            $data['must_change_password'] = true;
                        }

                        return $data;
                    })
                    ->after(function (array $data, User $record) {
                        if (filled($data['password'] ?? null) && $record->isNot(auth()->user())) {
                            $record->tokens()->delete();
                            AuditLogger::log('user.password_reset', $record, changes: ['by_admin' => true]);
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
