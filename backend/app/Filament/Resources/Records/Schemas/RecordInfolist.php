<?php

namespace App\Filament\Resources\Records\Schemas;

use App\Filament\Resources\Projects\ProjectResource;
use App\Models\Record;
use App\Models\RecordRevision;
use App\Support\FormAnswers;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RecordInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Resumo')
                ->columnSpan(['default' => 3, 'lg' => 1])
                ->schema([
                    TextEntry::make('code')->label('Código')->weight('bold')->size('lg')->placeholder('—'),
                    TextEntry::make('project.name')->label('Projeto')
                        ->url(fn (Record $r) => ProjectResource::getUrl('view', ['record' => $r->project])),
                    TextEntry::make('user.name')->label('Técnico'),
                    TextEntry::make('client_created_at')->label('Recolhido em')->dateTime('d/m/Y H:i'),
                    TextEntry::make('synced_at')->label('Sincronizado em')->dateTime('d/m/Y H:i'),
                    TextEntry::make('status')->label('Estado')->badge()
                        ->formatStateUsing(fn ($state) => $state === 'draft' ? 'Rascunho' : 'Completo')
                        ->color(fn ($state) => $state === 'draft' ? 'gray' : 'success'),
                    TextEntry::make('version')->label('Versão')
                        ->formatStateUsing(fn (Record $r) => "{$r->version} · formulário v".($r->formVersion?->version ?? '?')),
                    TextEntry::make('deleted_at')->label('Apagado em')->dateTime('d/m/Y H:i')->color('danger')
                        ->visible(fn (Record $r) => $r->trashed()),
                ]),

            Section::make('Fotografias')
                ->columnSpan(['default' => 3, 'lg' => 2])
                ->schema([
                    ViewEntry::make('photos')->hiddenLabel()->view('filament.components.record-photos'),
                ]),

            Section::make('Localização')
                ->columnSpanFull()
                ->visible(fn (Record $r) => $r->latitude !== null)
                ->schema([
                    Grid::make(['default' => 2, 'md' => 4])->schema([
                        TextEntry::make('latitude')->label('Latitude')->numeric(decimalPlaces: 6),
                        TextEntry::make('longitude')->label('Longitude')->numeric(decimalPlaces: 6),
                        TextEntry::make('gps_accuracy')->label('Precisão')
                            ->formatStateUsing(fn ($state, Record $r) => '±'.round($state).' m'.($r->location_source === 'manual' ? ' · ajustada manualmente' : '')),
                        TextEntry::make('altitude')->label('Altitude')->suffix(' m')->placeholder('—'),
                    ]),
                    ViewEntry::make('map')->hiddenLabel()->view('filament.components.record-map'),
                ]),

            Section::make('Respostas')
                ->columnSpanFull()
                ->schema(fn (Record $record) => collect(FormAnswers::sections($record->formVersion, $record->form_data ?? []))
                    ->map(fn ($s) => Section::make($s['section'])->compact()->columns(2)->schema(
                        collect($s['rows'])->map(fn ($row) => TextEntry::make('answer_'.$row['key'])
                            ->label($row['label'])
                            ->state($row['value']))->all()
                    ))->all() ?: [TextEntry::make('no_answers')->hiddenLabel()->state('Sem respostas.')]),

            Section::make('Conflitos por resolver')
                ->columnSpanFull()
                ->icon('heroicon-o-exclamation-triangle')
                ->iconColor('warning')
                ->visible(fn (Record $r) => $r->has_conflict)
                ->description('Um técnico alterou este registo com base numa versão antiga. Nada foi sobrescrito: use "Resolver conflito".')
                ->schema(fn (Record $record) => $record->pendingConflicts()->with('user')->get()->map(
                    fn (RecordRevision $c) => TextEntry::make('conflict_'.$c->id)
                        ->label(($c->user?->name ?? '—').' · '.$c->created_at->format('d/m/Y H:i').' · baseado na versão '.$c->base_version)
                        ->state(collect(FormAnswers::sections($record->formVersion, $c->form_data))
                            ->flatMap(fn ($s) => $s['rows'])
                            ->filter(fn ($row) => ($record->form_data[$row['key']] ?? null) !== ($c->form_data[$row['key']] ?? null))
                            ->map(fn ($row) => "{$row['label']}: {$row['value']}")
                            ->implode(' · ') ?: 'Sem diferenças nas respostas (alteração de localização).'),
                )->all()),

            Section::make('Histórico')
                ->columnSpanFull()
                ->collapsed()
                ->schema(fn (Record $record) => [
                    TextEntry::make('history')->hiddenLabel()->listWithLineBreaks()->state(
                        $record->revisions()->with(['user', 'resolver'])->get()->map(fn (RecordRevision $rev) => match ($rev->kind) {
                            RecordRevision::KIND_CONFLICT => $rev->created_at->format('d/m/Y H:i').' — conflito de '.($rev->user?->name ?? '—')
                                .($rev->resolved_at ? ' ('.($rev->resolution === 'accepted' ? 'aceite' : 'rejeitado').' por '.($rev->resolver?->name ?? '—').')' : ' (por resolver)'),
                            default => $rev->created_at->format('d/m/Y H:i').' — versão '.$rev->version.' substituída',
                        })->all() ?: ['Sem alterações desde a criação.']
                    ),
                ]),
        ]);
    }
}
