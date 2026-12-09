<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\LastSeen;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Administração';

    protected static ?string $intro = 'Contas de acesso ao painel e à app.';

    protected static ?string $title = 'Equipa';

    protected static string $resource = UserResource::class;

    /** "Ativos hoje" (fase 5): quem sincronizou hoje — a app não está sempre ligada, por isso não há "online". */
    public function getSubheading(): ?string
    {
        $n = LastSeen::activeTodayQuery()->count();

        return static::$intro.' '.match ($n) {
            0 => 'Ninguém sincronizou hoje.',
            1 => '1 pessoa ativa hoje (sincronizou hoje).',
            default => "{$n} pessoas ativas hoje (sincronizaram hoje).",
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Novo utilizador')
                // palavra-passe escolhida pelo administrador: a pessoa define a sua no primeiro login
                ->mutateDataUsing(fn (array $data) => $data + ['must_change_password' => true]),
        ];
    }
}
