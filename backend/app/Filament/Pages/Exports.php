<?php

namespace App\Filament\Pages;

use App\Filament\Support\ExportAction;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Exportações (ponto 30): um, vários ou todos os projetos. */
class Exports extends Page
{
    use \App\Filament\Support\PageIntro;

    protected static string $eyebrow = 'Dados de campo';

    protected static ?string $intro = 'Descarregue os dados recolhidos para análise e relatórios.';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static string|UnitEnum|null $navigationGroup = 'Trabalho de campo';

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Exportações';

    protected static ?string $title = 'Exportações';

    protected static ?string $slug = 'exportacoes';

    protected string $view = 'filament.pages.exports';

    public function exportAction(): Action
    {
        return ExportAction::make()->label('Nova exportação')->color('primary')->size('lg');
    }

    /** Últimas exportações feitas (auditoria, ponto 27). */
    public function getRecentExports()
    {
        return AuditLog::query()
            ->where('action', 'project.exported')
            ->with(['user:id,name', 'project:id,name'])
            ->latest('id')
            ->limit(15)
            ->get();
    }
}
