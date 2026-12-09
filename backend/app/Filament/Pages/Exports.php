<?php

namespace App\Filament\Pages;

use App\Filament\Support\ExportAction;
use App\Models\AuditLog;
use App\Models\DataExport;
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

    /** Exportações pedidas (fase 5: em fila); a auditoria continua a registar cada uma (ponto 27). */
    public function getRecentExports()
    {
        return DataExport::query()->with('user:id,name')->latest('id')->limit(20)->get();
    }

    /** Exportações anteriores à fila (só no histórico da auditoria). */
    public function getOlderExports()
    {
        return AuditLog::query()
            ->where('action', 'project.exported')
            ->where('created_at', '<', DataExport::query()->min('created_at') ?? now())
            ->with(['user:id,name', 'project:id,name'])
            ->latest('id')
            ->limit(10)
            ->get();
    }
}
