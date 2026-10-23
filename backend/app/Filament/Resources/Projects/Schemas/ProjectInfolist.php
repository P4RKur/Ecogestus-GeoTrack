<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Services\Projects\ProjectManager;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 2, 'md' => 4])->schema([
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge()
                            ->formatStateUsing(fn (Project $p) => $p->isArchived() ? 'Arquivado' : $p->status->label())
                            ->color(fn (Project $p) => $p->isArchived() ? 'gray' : $p->status->color()),
                        TextEntry::make('records_count')->label('Registos')->numeric(locale: 'pt'),
                        TextEntry::make('photos_count')->label('Fotografias')->numeric(locale: 'pt'),
                        TextEntry::make('members_count')->label('Equipa'),
                    ]),
                ]),
            Section::make('Formulário')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('form_state')
                        ->hiddenLabel()
                        ->state(fn (Project $p) => self::formState($p))
                        ->badge()
                        ->color(fn (Project $p) => match (true) {
                            $p->status === ProjectStatus::Draft => 'gray',
                            $p->form_unlocked_at !== null => 'warning',
                            default => 'success',
                        })
                        ->icon(fn (Project $p) => $p->status !== ProjectStatus::Draft && $p->form_unlocked_at === null
                            ? 'heroicon-o-lock-closed' : 'heroicon-o-pencil-square'),
                    TextEntry::make('form_hint')
                        ->hiddenLabel()
                        ->state(fn (Project $p) => app(ProjectManager::class)->formLockReason($p, auth()->user())
                            ?? ($p->status === ProjectStatus::Draft
                                ? 'Reveja as perguntas no separador "Formulário" em baixo. Ao ativar, o formulário é publicado e bloqueado.'
                                : 'Faça as alterações no separador "Formulário" e depois use "Publicar nova versão".')),
                ]),
            Section::make('Formulário do percurso')
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('track_form_state')
                        ->hiddenLabel()
                        ->state(fn (Project $p) => self::trackFormState($p))
                        ->badge()
                        ->color(fn (Project $p) => match (true) {
                            $p->trackFormFields()->where('active', true)->doesntExist() && ! $p->current_track_form_version_id => 'gray',
                            $p->status === ProjectStatus::Draft || $p->track_form_unlocked_at !== null || ! $p->current_track_form_version_id => 'warning',
                            default => 'success',
                        })
                        ->icon(fn (Project $p) => $p->current_track_form_version_id && $p->track_form_unlocked_at === null
                            ? 'heroicon-o-lock-closed' : 'heroicon-o-pencil-square'),
                ]),
            Section::make('Detalhes')
                ->columnSpanFull()
                ->collapsed()
                ->columns(3)
                ->schema([
                    TextEntry::make('code_prefix')->label('Prefixo'),
                    TextEntry::make('client')->label('Cliente')->placeholder('—'),
                    TextEntry::make('location')->label('Local')->placeholder('—'),
                    TextEntry::make('start_date')->label('Início')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('end_date')->label('Fim')->date('d/m/Y')->placeholder('—'),
                    TextEntry::make('owner.name')->label('Responsável')->placeholder('—'),
                    TextEntry::make('description')->label('Descrição')->placeholder('—')->columnSpanFull(),
                ]),
        ]);
    }

    private static function trackFormState(Project $p): string
    {
        $count = $p->trackFormFields()->where('active', true)->count();
        $v = $p->currentTrackFormVersion?->version;

        return match (true) {
            $count === 0 && ! $v => 'Sem formulário: os percursos começam logo, sem perguntas',
            $p->status === ProjectStatus::Draft => "Rascunho · {$count} perguntas · publicado ao ativar o projeto",
            ! $v => "Por publicar · {$count} perguntas · use \"Publicar formulário do percurso\"",
            $p->track_form_unlocked_at !== null => "Desbloqueado para alteração (em uso: v{$v}) · {$count} perguntas",
            default => "Bloqueado · versão {$v} · {$count} perguntas",
        };
    }

    private static function formState(Project $p): string
    {
        $count = $p->formFields()->where('active', true)->count();
        $v = $p->currentFormVersion?->version;

        return match (true) {
            $p->status === ProjectStatus::Draft => "Rascunho · {$count} perguntas · editável",
            $p->form_unlocked_at !== null => "Desbloqueado para alteração (em uso: v{$v}) · {$count} perguntas",
            default => "Bloqueado · versão {$v} · {$count} perguntas",
        };
    }
}
