<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Resources\Records\RecordResource;
use App\Filament\Resources\Records\Tables\RecordsTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

/** Registos deste projeto (a tabela completa, com todos os filtros, está em Registos). */
class RecordsRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'records';

    protected static ?string $title = 'Registos';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-map-pin';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return RecordsTable::configure($table, withProject: false, project: $this->getOwnerRecord())
            ->recordUrl(fn ($record) => RecordResource::getUrl('view', ['record' => $record]));
    }
}
