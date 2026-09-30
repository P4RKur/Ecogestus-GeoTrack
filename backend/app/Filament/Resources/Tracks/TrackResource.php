<?php

namespace App\Filament\Resources\Tracks;

use App\Filament\Resources\Tracks\Pages\ListTracks;
use App\Filament\Resources\Tracks\Pages\ViewTrack;
use App\Filament\Resources\Tracks\Schemas\TrackInfolist;
use App\Filament\Resources\Tracks\Tables\TracksTable;
use App\Models\Track;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Percursos dos técnicos (docs/PERCURSOS.md). Só de leitura: nascem na app. */
class TrackResource extends Resource
{
    protected static ?string $model = Track::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static string|UnitEnum|null $navigationGroup = 'Trabalho de campo';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'percursos';

    protected static ?string $modelLabel = 'percurso';

    protected static ?string $pluralModelLabel = 'percursos';

    public static function infolist(Schema $schema): Schema
    {
        return TrackInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TracksTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTracks::route('/'),
            'view' => ViewTrack::route('/{record}'),
        ];
    }
}
