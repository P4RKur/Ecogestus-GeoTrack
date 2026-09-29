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
