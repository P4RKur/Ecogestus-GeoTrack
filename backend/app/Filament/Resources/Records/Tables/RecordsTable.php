<?php

namespace App\Filament\Resources\Records\Tables;

use App\Filament\Resources\Records\RecordResource;
use App\Filament\Support\AnswersFilter;
use App\Filament\Support\Person;
use App\Models\Project;
use App\Models\Record;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RecordsTable
{
    public static function configure(Table $table, bool $withProject = true, ?Project $project = null): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['project:id,uuid,name,code_prefix', 'user:id,name,initials'])
                ->withCount('photos'))
            ->columns(array_values(array_filter([
                // Código e local juntos, como no Figma ("Código / localização"); a pesquisa cobre os dois.
                TextColumn::make('code')
                    ->label('Código / local')
                    ->searchable(query: fn (Builder $query, string $search) => static::search($query, $search))
                    ->sortable()
                    ->weight('bold')
                    ->placeholder('—')
                    ->description(fn (Record $r) => ($t = self::title($r)) === '—' ? null : $t),
                $withProject ? TextColumn::make('project.name')->label('Projeto')->sortable()->limit(28)->tooltip(fn (Record $r) => $r->project->name)->toggleable() : null,
                TextColumn::make('user.name')->label('Técnico')->sortable()
                    ->formatStateUsing(fn (Record $r) => Person::chip($r->user))
                    ->html(),
                TextColumn::make('client_created_at')->label('Data')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('photos_count')->label('Fotos')->icon('heroicon-m-camera')->iconColor('gray'),
                TextColumn::make('gps_accuracy')->label('GPS')
                    ->formatStateUsing(fn ($state, Record $r) => $state === null ? '—' : '±'.round($state).' m'.($r->location_source === 'manual' ? ' (manual)' : ''))
                    ->color(fn ($state) => match (true) {
                        $state === null => 'gray',
                        $state <= 10 => 'success',
                        $state <= 25 => 'warning',
                        default => 'danger',
                    })
                    ->toggleable(),
                // Um só estado, como no Figma: o conflito por resolver e o apagado têm prioridade.
                TextColumn::make('status')->label('Estado')->badge()
                    ->state(fn (Record $r) => self::state($r))
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'deleted' => 'Apagado',
                        'conflict' => 'Conflito',
                        'draft' => 'Rascunho',
                        default => 'Completo',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'deleted' => 'gray',
                        'conflict' => 'danger',
                        'draft' => 'warning',
                        default => 'success',
                    }),
            ])))
            ->defaultSort('client_created_at', 'desc')
            ->filters(array_values(array_filter([
                $withProject ? SelectFilter::make('project')->label('Projeto')->relationship('project', 'name')->searchable()->preload()
                    ->modifyFormFieldUsing(fn (Select $field) => $field->live()) : null, // live: mostra/esconde o filtro Respostas
                SelectFilter::make('user')->label('Técnico')->relationship('user', 'name')->searchable()->preload(),
                Filter::make('period')
                    ->schema([
                        DatePicker::make('from')->label('De')->native(false),
                        DatePicker::make('until')->label('Até')->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('client_created_at', '>=', $d))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->whereDate('client_created_at', '<=', $d))),
                TernaryFilter::make('has_conflict')->label('Com conflito'),
                SelectFilter::make('status')->label('Estado')->options(['complete' => 'Completo', 'draft' => 'Rascunho']),
                TrashedFilter::make()->label('Apagados'),
                AnswersFilter::make($project),
            ])))
            ->filtersFormColumns(2)
            ->filtersFormWidth('3xl')
            ->recordActions([ViewAction::make()->iconButton()->icon('heroicon-o-eye')])
            ->recordUrl(fn (Record $r) => RecordResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('Sem registos')
            ->emptyStateDescription('Os registos aparecem aqui quando os técnicos sincronizam.');
    }

    /**
     * Pesquisa por código ou por qualquer resposta do registo (local, estabelecimento, n.º de contentor…),
     * seja qual for o formulário do projeto. Só os valores, não os nomes dos campos.
     * Usada na tabela e na pesquisa global do painel.
     */
    public static function search(Builder $query, string $search): Builder
    {
        $like = '%'.addcslashes(trim($search), '%_\\').'%';

        return $query->where(fn (Builder $w) => $w
            ->where('code', 'ilike', $like)
            ->orWhereRaw(
                "exists (select 1 from jsonb_each_text(case when jsonb_typeof(records.form_data::jsonb) = 'object' then records.form_data::jsonb else '{}'::jsonb end) f where f.value ilike ?)",
                [$like],
            ));
    }

    public static function state(Record $r): string
    {
        return match (true) {
            $r->trashed() => 'deleted',
            (bool) $r->has_conflict => 'conflict',
            $r->status === 'draft' => 'draft',
            default => 'complete',
        };
    }

    public static function title(Record $r): string
    {
        foreach (['estabelecimento', 'horeca_nome', 'localidade', 'freguesia'] as $k) {
            if (filled($r->form_data[$k] ?? null)) {
                return (string) $r->form_data[$k];
            }
        }

        return '—';
    }
}
