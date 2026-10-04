<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo utilizador')
                // palavra-passe escolhida pelo administrador: a pessoa define a sua no primeiro login
                ->mutateDataUsing(fn (array $data) => $data + ['must_change_password' => true]),
        ];
    }
}
