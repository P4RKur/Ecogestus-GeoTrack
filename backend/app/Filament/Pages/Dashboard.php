<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Support\PageIntro;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/** Painel (protótipo Figma "Visão geral"): cartões, atividade, estado da operação e projetos em curso. */
class Dashboard extends BaseDashboard
{
    use PageIntro;

    protected static ?string $title = 'Painel';

    protected static string $eyebrow = 'Visão geral';

    public function getHeading(): string|Htmlable
    {
        $hour = (int) now(config('geotrack.display_timezone'))->format('G');
        $greeting = match (true) {
            $hour < 6 || $hour >= 20 => 'Boa noite',
            $hour < 13 => 'Bom dia',
            default => 'Boa tarde',
        };
        $name = strtok((string) auth()->user()?->name, ' ') ?: '';

        return $this->introHeading(trim("{$greeting}, {$name}", ', ').'.');
    }

    public function getSubheading(): ?string
    {
        return 'O resumo do trabalho de campo em todos os projetos.';
    }

    public function getColumns(): int|array
    {
        return ['default' => 1, 'lg' => 3];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('newProject')
                ->label('Novo projeto')
                ->icon('heroicon-m-plus')
                ->url(ProjectResource::getUrl('create'))
                ->visible(fn () => ProjectResource::canCreate()),
        ];
    }
}
