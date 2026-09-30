<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Filament\Resources\Tracks\Tables\TracksTable;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

/** Percursos deste projeto (a lista completa, com todos os filtros, está em Percursos). */
class TracksRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'tracks';

    protected static ?string $title = 'Percursos';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-arrow-trending-up';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return TracksTable::configure($table, withProject: false);
    }
}
