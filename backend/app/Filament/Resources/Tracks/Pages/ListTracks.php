<?php

namespace App\Filament\Resources\Tracks\Pages;

use App\Filament\Resources\Tracks\TrackResource;
use Filament\Resources\Pages\ListRecords;

class ListTracks extends ListRecords
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Dados de campo';

    protected static ?string $intro = 'Percursos gravados pelos técnicos, com distância, tempo e paragens.';

    protected static string $resource = TrackResource::class;
}
