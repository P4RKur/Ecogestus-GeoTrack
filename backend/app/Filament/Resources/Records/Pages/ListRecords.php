<?php

namespace App\Filament\Resources\Records\Pages;

use App\Filament\Resources\Records\RecordResource;
use Filament\Resources\Pages\ListRecords as BaseListRecords;

class ListRecords extends BaseListRecords
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Dados de campo';

    protected static ?string $intro = 'Consulte e valide a informação recolhida pelas equipas.';

    protected static string $resource = RecordResource::class;
}
