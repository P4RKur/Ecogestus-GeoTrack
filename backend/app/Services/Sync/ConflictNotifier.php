<?php

namespace App\Services\Sync;

use App\Enums\UserRole;
use App\Filament\Resources\Records\RecordResource;
use App\Models\Record;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

/**
 * Fase 5: avisa os administradores no sino do painel quando uma sincronização cria conflitos.
 * Um aviso por projeto e por envio (não um por registo). Nunca impede a sincronização.
 */
class ConflictNotifier
{
    /** @param  array<int, array{uuid?: string, status?: string}>  $results  resultado do push */
    public function notify(User $from, array $results): void
    {
        $uuids = collect($results)->where('status', 'conflict')->pluck('uuid')->filter()->values();
        if ($uuids->isEmpty()) {
            return;
        }

        try {
            $admins = User::query()->where('role', UserRole::Admin)->where('is_active', true)->get();
            if ($admins->isEmpty()) {
                return;
            }

            Record::query()
                ->whereIn('uuid', $uuids)
                ->with('project:id,name')
                ->get(['id', 'uuid', 'code', 'project_id'])
                ->groupBy('project_id')
                ->each(function ($records) use ($admins, $from) {
                    $n = $records->count();
                    $first = $records->first();
                    $url = $n === 1
                        ? RecordResource::getUrl('view', ['record' => $first], panel: 'admin')
                        : RecordResource::getUrl('index', ['filters' => ['has_conflict' => ['value' => 1]]], panel: 'admin');

                    Notification::make()
                        ->warning()
                        ->icon('heroicon-o-exclamation-triangle')
                        ->title($n === 1 ? 'Novo conflito para rever' : "{$n} novos conflitos para rever")
                        ->body(($first->project?->name ?? 'Projeto').' · enviado por '.$from->name
                            .($n === 1 ? ' · '.($first->code ?? 'registo') : ''))
                        ->actions([Action::make('review')->label('Rever')->button()->url($url)])
                        ->sendToDatabase($admins);
                });
        } catch (Throwable $e) {
            report($e); // um aviso que falhe nunca pode fazer falhar a sincronização
        }
    }
}
