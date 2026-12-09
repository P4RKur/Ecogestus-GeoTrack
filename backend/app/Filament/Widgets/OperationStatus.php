<?php

namespace App\Filament\Widgets;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Records\RecordResource;
use App\Models\Photo;
use App\Models\Record;
use App\Models\User;
use Filament\Widgets\Widget;

/**
 * "Estado da operação" do Figma, só com dados reais (sem pontuação inventada): o que precisa de atenção.
 * Verde quando está tudo em dia; âmbar/vermelho com o número e o atalho para rever.
 */
class OperationStatus extends Widget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    protected string $view = 'filament.widgets.operation-status';

    protected function getViewData(): array
    {
        $records = RecordResource::getUrl('index');
        $conflicts = Record::where('has_conflict', true)->count();
        $drafts = Record::where('status', 'draft')->count();
        // fotografias anunciadas pela app há mais de 1 dia e ainda sem ficheiro no servidor
        $missingPhotos = Photo::whereNull('uploaded_at')->whereHas('record')->where('created_at', '<', now()->subDay())->count();
        // técnicos de projetos ativos que não sincronizam há mais de 3 dias
        $silent = User::where('role', UserRole::Technician)->where('is_active', true)
            ->whereHas('projects', fn ($q) => $q->where('status', ProjectStatus::Active)->whereNull('archived_at'))
            ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subDays(3)))
            ->count();

        $items = [
            ['label' => 'Conflitos por resolver', 'count' => $conflicts, 'tone' => 'danger',
                'url' => $records.'?'.http_build_query(['filters' => ['has_conflict' => ['value' => 1]]])],
            ['label' => 'Registos em rascunho', 'count' => $drafts, 'tone' => 'warning',
                'url' => $records.'?'.http_build_query(['filters' => ['status' => ['value' => 'draft']]])],
            ['label' => 'Fotografias por receber', 'count' => $missingPhotos, 'tone' => 'warning', 'url' => null],
            ['label' => 'Técnicos sem sincronizar há 3+ dias', 'count' => $silent, 'tone' => 'warning', 'url' => null],
        ];

        $open = collect($items)->where('count', '>', 0)->count();

        return [
            'items' => $items,
            'summary' => $open === 0 ? 'Tudo em dia' : ($open === 1 ? '1 ponto a acompanhar' : "{$open} pontos a acompanhar"),
            'ok' => $open === 0,
        ];
    }
}
