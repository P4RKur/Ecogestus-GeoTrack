<?php

namespace App\Filament\Resources\Records;

use App\Filament\Resources\Records\Pages\ListRecords;
use App\Filament\Resources\Records\Pages\ViewRecord;
use App\Filament\Resources\Records\Schemas\RecordInfolist;
use App\Filament\Resources\Records\Tables\RecordsTable;
use App\Models\Record;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class RecordResource extends Resource
{
    protected static ?string $model = Record::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Trabalho de campo';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'registos';

    protected static ?string $modelLabel = 'registo';

    protected static ?string $pluralModelLabel = 'registos';

    protected static ?string $recordTitleAttribute = 'code';

    // ------------------------------------------------------------ pesquisa global (fase 5)

    protected static int $globalSearchResultsLimit = 8;

    protected static ?int $globalSearchSort = 1;

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()
            ->with(['project:id,name', 'user:id,name'])
            ->latest('client_created_at');
    }

    /** Mesma pesquisa da tabela: código ou local (estabelecimento, localidade…). */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        RecordsTable::search($query, $search);
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        return $record->code ?? 'Registo sem código';
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Record $record */
        $place = RecordsTable::title($record);

        return array_filter([
            'Local' => $place === '—' ? null : $place,
            'Projeto' => $record->project?->name,
            'Técnico' => $record->user?->name,
        ]);
    }

    /** Conflitos por resolver aparecem no menu (ponto 26). */
    public static function getNavigationBadge(): ?string
    {
        $n = Record::where('has_conflict', true)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Registos com conflitos por resolver';
    }

    public static function infolist(Schema $schema): Schema
    {
        return RecordInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RecordsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function canCreate(): bool
    {
        return false; // os registos nascem na app, no terreno
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecords::route('/'),
            'view' => ViewRecord::route('/{record}'),
        ];
    }
}
