<?php

namespace App\Filament\Resources\Projects\RelationManagers;

use App\Enums\FieldType;
use App\Enums\FormKind;
use App\Enums\ProjectStatus;
use App\Exceptions\ProjectRuleException;
use App\Models\Project;
use App\Models\ProjectFormField;
use App\Services\Projects\ProjectManager;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Editor das perguntas do projeto. Livre em rascunho; depois de ativo, só o responsável,
 * com o formulário desbloqueado e com as regras de docs/FORMULARIOS.md §2.
 *
 * Serve o formulário do registo; TrackFormFieldsRelationManager reutiliza-o para o do percurso.
 */
class FormFieldsRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'formFields';

    protected static ?string $title = 'Formulário';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-clipboard-document-list';

    /** Que formulário do projeto este separador edita. */
    protected static FormKind $formKind = FormKind::Record;

    private function manager(): ProjectManager
    {
        return app(ProjectManager::class);
    }

    private function project(): Project
    {
        /** @var Project */
        return $this->getOwnerRecord();
    }

    private function editable(): bool
    {
        return $this->manager()->canEditForm($this->project(), auth()->user(), static::$formKind);
    }

    public function isReadOnly(): bool
    {
        return ! $this->editable();
    }

    // ================================================================== formulário da pergunta

    public function form(Schema $schema): Schema
    {
        $project = $this->project();
        $published = fn (?ProjectFormField $record) => $record && $this->manager()->isFieldPublished($record);

        return $schema->components([
            Section::make('Pergunta')->columns(2)->schema([
                TextInput::make('label')->label('Texto da pergunta')->required()->maxLength(255)->columnSpanFull(),
                Select::make('type')
                    ->label('Tipo')
                    ->options(collect(FieldType::editorTypes())->mapWithKeys(fn (FieldType $t) => [$t->value => $t->label()]))
                    ->required()
                    ->live()
                    ->disabled($published)
                    ->helperText(fn (?ProjectFormField $record) => $published($record) ? 'Já publicada: o tipo não pode mudar.' : null),
                TextInput::make('section_label')
                    ->label('Secção')
                    ->required()
                    ->datalist(fn () => $project->formFieldsOf(static::$formKind)->reorder('order')->pluck('section_label')->unique()->values()->all())
                    ->helperText('Escolha uma existente ou escreva uma nova.'),
                Textarea::make('help_text')
                    ->label(fn (Get $get) => $get('type') === FieldType::Note->value ? 'Texto da nota' : 'Ajuda para o técnico')
                    ->rows(2)
                    ->columnSpanFull(),
                Toggle::make('required')
                    ->label('Obrigatória')
                    ->visible(fn (Get $get) => $get('type') !== FieldType::Note->value),
            ]),

            Section::make('Opções')
                ->visible(fn (Get $get) => in_array($get('type'), [FieldType::SingleSelect->value, FieldType::MultiSelect->value], true))
                ->schema([
                    Repeater::make('options')
                        ->hiddenLabel()
                        ->schema([
                            TextInput::make('label')->label('Opção')->required(),
                            TextInput::make('value')->label('Valor interno')->helperText('Automático se vazio'),
                            Toggle::make('hidden')->label('Ocultar')->inline(false),
                        ])
                        ->columns(3)
                        ->minItems(1)
                        ->reorderable()
                        ->addActionLabel('Adicionar opção')
                        ->itemLabel(fn (array $state) => $state['label'] ?? null)
                        ->deletable(fn (?ProjectFormField $record) => ! $published($record))
                        ->helperText(fn (?ProjectFormField $record) => $published($record)
                            ? 'Pergunta publicada: as opções existentes não podem ser apagadas, mas podem ser ocultadas.' : null),
                ]),

            Section::make('Configuração')
                ->columns(3)
                ->visible(fn (Get $get) => in_array($get('type'), [
                    FieldType::Integer->value, FieldType::Decimal->value, FieldType::Slider->value, FieldType::Counter->value,
                    FieldType::Rating->value, FieldType::Text->value, FieldType::LongText->value,
                ], true))
                ->schema([
                    TextInput::make('config.min')->label('Mínimo')->numeric()
                        ->visible(fn (Get $get) => in_array($get('type'), ['integer', 'decimal', 'slider', 'counter'], true)),
                    TextInput::make('config.max')->label('Máximo')->numeric()
                        ->visible(fn (Get $get) => in_array($get('type'), ['integer', 'decimal', 'slider', 'counter'], true)),
                    TextInput::make('config.unit')->label('Unidade')->placeholder('L, kg, m³, %')
                        ->visible(fn (Get $get) => in_array($get('type'), ['integer', 'decimal', 'slider', 'counter'], true)),
                    TextInput::make('config.step')->label('Passo')->numeric()->placeholder('25')
                        ->visible(fn (Get $get) => $get('type') === 'slider'),
                    Select::make('config.max')->label('Escala')->options(array_combine(range(3, 10), array_map(fn ($n) => "1 a {$n}", range(3, 10))))
                        ->default(5)
                        ->visible(fn (Get $get) => $get('type') === 'rating'),
                    TextInput::make('config.low_label')->label('Etiqueta do mínimo')->placeholder('Mau')
                        ->visible(fn (Get $get) => $get('type') === 'rating'),
                    TextInput::make('config.high_label')->label('Etiqueta do máximo')->placeholder('Muito bom')
                        ->visible(fn (Get $get) => $get('type') === 'rating'),
                    TextInput::make('config.max_length')->label('Máx. caracteres')->numeric()->minValue(1)
                        ->visible(fn (Get $get) => in_array($get('type'), ['text', 'long_text'], true)),
                ]),

            // Valor por omissão personalizado: só em perguntas obrigatórias (docs/FORMULARIOS.md §3.1).
            // Vazio = regra automática do tipo. Muda-se como o resto: desbloquear → editar → publicar nova versão.
            Section::make('Valor por omissão')
                ->description('Valor já preenchido num registo novo; o técnico pode mudá-lo. Vazio = regra automática.')
                ->collapsible()
                ->visible(fn (Get $get) => (bool) $get('required') && in_array($get('type'), self::CUSTOM_DEFAULT_TYPES, true))
                ->schema([
                    Select::make('default_choice')
                        ->label('Opção por omissão')
                        ->options(fn (Get $get) => self::optionLabels($get('options')))
                        ->placeholder('Automático: a primeira opção')
                        ->visible(fn (Get $get) => $get('type') === FieldType::SingleSelect->value),
                    Select::make('default_choices')
                        ->label('Opções por omissão')
                        ->multiple()
                        ->options(fn (Get $get) => self::optionLabels($get('options')))
                        ->placeholder('Automático: só a primeira opção')
                        ->visible(fn (Get $get) => $get('type') === FieldType::MultiSelect->value),
                    Select::make('default_bool')
                        ->label('Resposta por omissão')
                        ->options(['true' => 'Sim', 'false' => 'Não'])
                        ->placeholder('Automático: Não')
                        ->visible(fn (Get $get) => $get('type') === FieldType::Boolean->value),
                    Select::make('default_rating')
                        ->label('Classificação por omissão')
                        ->options(fn (Get $get) => collect(range(1, (int) ($get('config.max') ?: 5)))->mapWithKeys(fn ($n) => [(string) $n => (string) $n])->all())
                        ->placeholder('Automático: nenhuma (o técnico escolhe)')
                        ->visible(fn (Get $get) => $get('type') === FieldType::Rating->value),
                    TextInput::make('default_number')
                        ->label('Número por omissão')
                        ->placeholder(fn (Get $get) => in_array($get('type'), [FieldType::Integer->value, FieldType::Decimal->value], true)
                            ? 'Automático: o mínimo, ou N/A' : 'Automático: o mínimo (0)')
                        ->helperText(fn (Get $get) => in_array($get('type'), [FieldType::Integer->value, FieldType::Decimal->value], true)
                            ? 'Um número entre o mínimo e o máximo, ou N/A.' : 'Um número entre o mínimo e o máximo.')
                        ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get) {
                            if ($value === null || $value === '') {
                                return;
                            }
                            $type = FieldType::tryFrom((string) $get('type'));
                            if ($value === FieldType::NOT_APPLICABLE && $type?->acceptsNotApplicable()) {
                                return;
                            }
                            $whole = in_array($type, [FieldType::Counter, FieldType::Integer], true);
                            if ($whole ? filter_var($value, FILTER_VALIDATE_INT) === false : ! is_numeric($value)) {
                                $fail($whole ? 'Escreva um número inteiro.' : 'Escreva um número.');

                                return;
                            }
                            $min = $get('config.min');
                            $max = $get('config.max');
                            $min = is_numeric($min) ? $min + 0 : ($type === FieldType::Counter || $type === FieldType::Slider ? 0 : null);
                            $max = is_numeric($max) ? $max + 0 : ($type === FieldType::Slider ? 100 : null);
                            if (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
                                $fail('Fora do intervalo da pergunta'.($min !== null ? " (mínimo {$min}" : ' (').($max !== null ? ($min !== null ? ', ' : '')."máximo {$max})" : ')').'.');
                            }
                        })
                        ->visible(fn (Get $get) => in_array($get('type'), [FieldType::Counter->value, FieldType::Integer->value, FieldType::Decimal->value, FieldType::Slider->value], true)),
                    TextInput::make('default_text')
                        ->label('Texto por omissão')
                        ->placeholder('Automático: N/A')
                        ->rule(fn (Get $get) => function (string $attribute, mixed $value, \Closure $fail) use ($get) {
                            $v = trim((string) $value);
                            if ($v === '' || $v === FieldType::NOT_APPLICABLE) {
                                return;
                            }
                            $ok = match ($get('type')) {
                                FieldType::Email->value => (bool) filter_var($v, FILTER_VALIDATE_EMAIL),
                                FieldType::Phone->value => (bool) preg_match('/^\+?[0-9 ()\-]{6,20}$/', $v),
                                default => true,
                            };
                            $ok || $fail($get('type') === FieldType::Email->value ? 'Email inválido.' : 'Telefone inválido.');
                        })
                        ->visible(fn (Get $get) => in_array($get('type'), [FieldType::Text->value, FieldType::LongText->value, FieldType::Phone->value, FieldType::Email->value], true)),
                ]),

            Section::make('Mostrar só se…')
                ->description('Deixe vazio para mostrar sempre.')
                ->collapsible()
                ->schema([
                    Placeholder::make('advanced_logic')
                        ->hiddenLabel()
                        ->content('Esta pergunta tem uma condição avançada (várias regras), que é mantida. Para a alterar, contacte a equipa técnica.')
                        ->visible(fn (Get $get) => (bool) $get('show_if_advanced')),
                    Grid::make(3)
                        ->hidden(fn (Get $get) => (bool) $get('show_if_advanced'))
                        ->schema([
                            Select::make('show_if_field')
                                ->label('Pergunta')
                                ->options(fn (?ProjectFormField $record) => $project->formFieldsOf(static::$formKind)
                                    ->whereIn('type', [...self::CHOICE_SOURCES, ...self::NUMBER_SOURCES])
                                    ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                                    ->orderBy('order')
                                    ->pluck('label', 'field_key'))
                                ->live()
                                // ao trocar de pergunta, a condição volta ao primeiro teste que faz sentido para o seu tipo
                                ->afterStateUpdated(fn (Set $set, ?string $state) => $set('show_if_op', $this->isNumberSource($state) ? 'gt' : 'is')),
                            Select::make('show_if_op')
                                ->label('Condição')
                                ->options(fn (Get $get) => $this->isNumberSource($get('show_if_field'))
                                    ? ['gt' => 'é maior que', 'gte' => 'é maior ou igual a', 'eq' => 'é igual a',
                                        'lt' => 'é menor que', 'lte' => 'é menor ou igual a', 'filled' => 'está respondida']
                                    : ['is' => 'é', 'is_not' => 'não é', 'filled' => 'está respondida'])
                                ->default('is')
                                ->live()
                                ->visible(fn (Get $get) => filled($get('show_if_field'))),
                            Select::make('show_if_values')
                                ->label('Valor(es)')
                                ->multiple()
                                ->options(fn (Get $get) => $this->valueOptions($get('show_if_field')))
                                ->visible(fn (Get $get) => filled($get('show_if_field')) && $get('show_if_op') !== 'filled'
                                    && ! $this->isNumberSource($get('show_if_field')))
                                ->required(fn (Get $get) => filled($get('show_if_field')) && $get('show_if_op') !== 'filled'
                                    && ! $this->isNumberSource($get('show_if_field'))),
                            TextInput::make('show_if_number')
                                ->label('Valor')
                                ->numeric()
                                ->visible(fn (Get $get) => $this->isNumberSource($get('show_if_field')) && $get('show_if_op') !== 'filled')
                                ->required(fn (Get $get) => $this->isNumberSource($get('show_if_field')) && $get('show_if_op') !== 'filled'),
                        ]),
                ]),
        ]);
    }

    private const MOVE_TO_START = '__inicio__';

    /** Secções pela ordem do formulário: section_key → nome. */
    private function sections(): array
    {
        return $this->project()->formFieldsOf(static::$formKind)->reorder()->orderBy('order')->get(['section_key', 'section_label'])
            ->unique('section_key')
            ->pluck('section_label', 'section_key')
            ->all();
    }

    /** Move o bloco de perguntas de uma secção para o início ou para depois de outra secção. */
    private function moveSection(string $sectionKey, string $afterKey): void
    {
        DB::transaction(function () use ($sectionKey, $afterKey) {
            $groups = $this->project()->formFieldsOf(static::$formKind)->reorder()->orderBy('order')->get()
                ->groupBy('section_key'); // mantém a ordem de aparecimento das secções

            $moving = $groups->pull($sectionKey);
            if (! $moving) {
                return;
            }

            $keys = $groups->keys()->values();
            $index = $afterKey === self::MOVE_TO_START ? 0 : (($i = $keys->search($afterKey)) === false ? $keys->count() : $i + 1);
            $keys->splice($index, 0, [$sectionKey]);
            $groups->put($sectionKey, $moving);

            $n = 0;
            foreach ($keys as $key) {
                foreach ($groups[$key] as $f) {
                    $f->order = ++$n * 10;
                    $f->isDirty() && $f->save();
                }
            }
        });
    }

    /** Reordena o formulário com a pergunta na nova secção/posição (ordens 10, 20, 30…). */
    private function moveField(ProjectFormField $field, string $sectionLabel, string $after): void
    {
        $project = $this->project();

        DB::transaction(function () use ($project, $field, $sectionLabel, $after) {
            $sectionKey = $project->formFieldsOf(static::$formKind)->where('section_label', $sectionLabel)->whereKeyNot($field->id)->value('section_key')
                ?? (Str::of(Str::ascii($sectionLabel))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value() ?: 'geral');

            $others = $project->formFieldsOf(static::$formKind)->whereKeyNot($field->id)->reorder()->orderBy('order')->get()->values();

            $index = match (true) {
                $after !== self::MOVE_TO_START && ($i = $others->search(fn ($o) => $o->field_key === $after)) !== false => $i + 1,
                // início da secção; secção nova (ou vazia) → fim do formulário
                default => $others->search(fn ($o) => $o->section_key === $sectionKey) === false
                    ? $others->count()
                    : $others->search(fn ($o) => $o->section_key === $sectionKey),
            };

            $field->section_label = $sectionLabel;
            $field->section_key = $sectionKey;
            $others->splice($index, 0, [$field]);

            foreach ($others as $i => $f) {
                $f->order = ($i + 1) * 10;
                $f->isDirty() && $f->save();
            }
        });
    }

    /** Tipos com valor por omissão personalizável (data e hora ficam sempre com o momento atual). */
    private const CUSTOM_DEFAULT_TYPES = ['single_select', 'multi_select', 'boolean', 'rating', 'counter', 'integer', 'decimal', 'slider', 'text', 'long_text', 'phone', 'email'];

    /** Opções visíveis do repetidor, por texto (o valor interno de uma opção nova só existe ao gravar). */
    private static function optionLabels(mixed $options): array
    {
        return collect(is_array($options) ? $options : [])
            ->reject(fn ($o) => ! empty($o['hidden']) || blank($o['label'] ?? null))
            ->mapWithKeys(fn ($o) => [(string) $o['label'] => (string) $o['label']])
            ->all();
    }

    /** Perguntas que podem servir de condição: por valor escolhido, ou por comparação numérica. */
    private const CHOICE_SOURCES = [FieldType::SingleSelect, FieldType::MultiSelect, FieldType::Boolean];

    private const NUMBER_SOURCES = [FieldType::Counter, FieldType::Integer, FieldType::Decimal, FieldType::Slider, FieldType::Rating];

    private function isNumberSource(?string $fieldKey): bool
    {
        if (! $fieldKey) {
            return false;
        }
        $type = $this->project()->formFieldsOf(static::$formKind)->where('field_key', $fieldKey)->value('type'); // já vem convertido pelo cast

        return in_array($type instanceof FieldType ? $type : FieldType::tryFrom((string) $type), self::NUMBER_SOURCES, true);
    }

    /** Valores possíveis da pergunta usada na condição. */
    private function valueOptions(?string $fieldKey): array
    {
        $field = $fieldKey ? $this->project()->formFieldsOf(static::$formKind)->where('field_key', $fieldKey)->first() : null;

        if (! $field) {
            return [];
        }
        if ($field->type === FieldType::Boolean) {
            return ['true' => 'Sim', 'false' => 'Não'];
        }

        return collect($field->options ?? [])->mapWithKeys(fn ($o) => [(string) $o['value'] => $o['label']])->all();
    }

    // ================================================================== tabela

    public function table(Table $table): Table
    {
        $editable = $this->editable();

        return $table
            ->recordTitleAttribute('label')
            ->description($this->manager()->formLockReason($this->project(), auth()->user(), static::$formKind))
            ->defaultSort('order')
            ->reorderable('order', $editable)
            ->groups([Group::make('section_label')->label('Secção')->collapsible()
                // secções pela ordem do formulário (não alfabética)
                ->orderQueryUsing(fn (Builder $query) => $query->orderBy('order'))])
            ->defaultGroup('section_label')
            ->paginated(false)
            ->columns([
                TextColumn::make('label')->label('Pergunta')->wrap()->description(fn (ProjectFormField $f) => $f->help_text),
                TextColumn::make('type')->label('Tipo')->badge()->color('gray')
                    ->formatStateUsing(fn (FieldType $state) => $state->label()),
                IconColumn::make('required')->label('Obrig.')->boolean(),
                IconColumn::make('conditional_logic')->label('Condição')
                    ->icon(fn ($state) => $state ? 'heroicon-o-eye' : null)
                    ->tooltip(fn (ProjectFormField $f) => $f->conditional_logic ? 'Só aparece em certas condições' : null),
                IconColumn::make('active')->label('Ativa')->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Nova pergunta')
                    ->modalHeading('Nova pergunta')
                    ->createAnotherAction(fn (Action $action) => $action->label('Criar e adicionar nova'))
                    ->visible($editable)
                    ->mutateDataUsing(fn (array $data) => $this->toModel($data, null)),
                // Substituir todas as perguntas pelas do mesmo formulário de outro projeto.
                Action::make('replaceFrom')
                    ->label('Copiar de outro projeto')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->visible($editable)
                    ->modalHeading(fn () => 'Substituir '.static::$formKind->noun().' pelo de outro projeto')
                    ->modalDescription(fn () => $this->project()->status === ProjectStatus::Draft
                        ? 'As perguntas atuais são substituídas pelas do projeto escolhido. Depois pode editá-las.'
                        : 'As perguntas atuais são substituídas pelas do projeto escolhido. As que já foram publicadas não se '
                            .'apagam: ficam desativadas (as respostas antigas mantêm-se). As alterações só chegam à app depois '
                            .'de "Publicar nova versão".')
                    ->modalSubmitActionLabel('Substituir')
                    ->schema([
                        Select::make('source')
                            ->label('Copiar de')
                            ->required()
                            ->searchable()
                            ->options(fn () => Project::query()
                                ->whereKeyNot($this->project()->getKey())
                                ->whereHas(static::$formKind === FormKind::Track ? 'trackFormFields' : 'formFields')
                                ->orderByRaw('archived_at is not null')->orderByDesc('created_at')
                                ->pluck('name', 'id'))
                            ->helperText(fn () => 'Só aparecem projetos com '.static::$formKind->noun().' preenchido.'),
                    ])
                    ->action(function (array $data) {
                        $project = $this->project();
                        $source = Project::findOrFail($data['source']);
                        $stats = [];
                        $this->guard(function () use ($project, $source, &$stats) {
                            $stats = $this->manager()->replaceFormFrom($project, $source, auth()->user(), static::$formKind);
                        });
                        Notification::make()->success()
                            ->title('Perguntas copiadas de "'.$source->name.'".')
                            ->body(collect([
                                $stats['copied'] + $stats['updated'] ? ($stats['copied'] + $stats['updated']).' pergunta(s) copiada(s)' : null,
                                $stats['deactivated'] ? $stats['deactivated'].' já publicada(s) desativada(s)' : null,
                                $stats['deleted'] ? $stats['deleted'].' removida(s)' : null,
                            ])->filter()->implode(' · '))
                            ->send();
                    }),
                // Mudar uma secção inteira de sítio (as perguntas vão com ela, pela mesma ordem).
                Action::make('moveSection')
                    ->label('Mover secção')
                    ->icon('heroicon-o-arrows-up-down')
                    ->color('gray')
                    ->visible(fn () => $editable && count($this->sections()) > 1)
                    ->modalHeading('Mover secção')
                    ->modalSubmitActionLabel('Mover')
                    ->schema([
                        Select::make('section')
                            ->label('Secção')
                            ->required()
                            ->options(fn () => $this->sections())
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('after', self::MOVE_TO_START)),
                        Select::make('after')
                            ->label('Posição')
                            ->required()
                            ->default(self::MOVE_TO_START)
                            ->options(fn (Get $get) => [self::MOVE_TO_START => 'No início do formulário'] + collect($this->sections())
                                ->except($get('section'))
                                ->map(fn ($label) => 'Depois de: '.$label)
                                ->all()),
                    ])
                    ->action(function (array $data) {
                        $project = $this->project();
                        $this->guard(fn () => $this->manager()->canEditForm($project, auth()->user(), static::$formKind)
                            ?: throw new ProjectRuleException('O formulário está bloqueado.'));
                        $this->moveSection($data['section'], $data['after']);
                        Notification::make()->success()->title('Secção movida.')->send();
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible($editable)
                    ->mutateRecordDataUsing(fn (array $data) => $this->toForm($data))
                    ->using(function (ProjectFormField $record, array $data) {
                        $data = $this->toModel($data, $record);
                        $this->guard(fn () => $this->manager()->assertFieldUpdateAllowed($record, $data));
                        $record->update($data);

                        return $record;
                    }),
                // Copiar uma pergunta (opções, configuração, valor por omissão, condição): fica logo a seguir à original.
                Action::make('duplicate')
                    ->label('Duplicar')
                    ->icon('heroicon-o-document-duplicate')
                    ->color('gray')
                    ->visible($editable)
                    ->modalHeading(fn (ProjectFormField $f) => 'Duplicar "'.$f->label.'"')
                    ->modalDescription('A cópia fica logo a seguir, com as mesmas opções, configuração e condição. Depois pode editá-la.')
                    ->modalSubmitActionLabel('Duplicar')
                    ->fillForm(fn (ProjectFormField $f) => ['label' => $f->label.' (cópia)'])
                    ->schema([TextInput::make('label')->label('Texto da nova pergunta')->required()->maxLength(255)])
                    ->action(function (ProjectFormField $f, array $data) {
                        $project = $this->project();
                        $this->guard(fn () => $this->manager()->canEditForm($project, auth()->user(), static::$formKind)
                            ?: throw new ProjectRuleException('O formulário está bloqueado.'));

                        DB::transaction(function () use ($f, $data, $project) {
                            // abre espaço logo a seguir à original
                            $project->formFieldsOf(static::$formKind)->where('order', '>', $f->order)->increment('order');

                            $copy = $f->replicate(['field_key', 'order']);
                            $copy->fill([
                                'label' => trim($data['label']),
                                'field_key' => $this->manager()->makeFieldKey($project, $data['label'], static::$formKind),
                                'order' => $f->order + 1,
                                'active' => true,
                            ])->save();
                        });

                        Notification::make()->success()->title('Pergunta duplicada.')->body('Edite a cópia para ajustar o que for preciso.')->send();
                    }),
                // Mudar a pergunta de sítio: outra secção e/ou outra posição ("no início" ou "depois de …").
                Action::make('move')
                    ->label('Mover')
                    ->icon('heroicon-o-arrows-up-down')
                    ->color('gray')
                    ->visible($editable)
                    ->modalHeading(fn (ProjectFormField $f) => 'Mover "'.$f->label.'"')
                    ->modalSubmitActionLabel('Mover')
                    ->fillForm(fn (ProjectFormField $f) => [
                        'section_label' => $f->section_label,
                        'after' => $this->project()->formFieldsOf(static::$formKind)->where('section_key', $f->section_key)
                            ->where('order', '<', $f->order)->reorder()->orderByDesc('order')->value('field_key') ?? self::MOVE_TO_START,
                    ])
                    ->schema(fn (ProjectFormField $f) => [
                        TextInput::make('section_label')
                            ->label('Secção')
                            ->required()
                            ->datalist(fn () => $this->project()->formFieldsOf(static::$formKind)->reorder('order')->pluck('section_label')->unique()->values()->all())
                            ->helperText('Escolha uma existente ou escreva uma nova (fica no fim do formulário).')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set) => $set('after', self::MOVE_TO_START)),
                        Select::make('after')
                            ->label('Posição')
                            ->required()
                            ->options(fn (Get $get) => [self::MOVE_TO_START => 'No início da secção'] + $this->project()->formFieldsOf(static::$formKind)
                                ->where('section_label', $get('section_label'))
                                ->whereKeyNot($f->id)
                                ->reorder()->orderBy('order')
                                ->pluck('label', 'field_key')
                                ->map(fn ($label) => 'Depois de: '.$label)
                                ->all()),
                    ])
                    ->action(function (ProjectFormField $f, array $data) {
                        $project = $this->project();
                        $this->guard(fn () => $this->manager()->canEditForm($project, auth()->user(), static::$formKind)
                            ?: throw new ProjectRuleException('O formulário está bloqueado.'));
                        $this->moveField($f, trim($data['section_label']), $data['after']);
                        Notification::make()->success()->title('Pergunta movida.')->send();
                    }),
                Action::make('toggleActive')
                    ->label(fn (ProjectFormField $f) => $f->active ? 'Desativar' : 'Reativar')
                    ->icon(fn (ProjectFormField $f) => $f->active ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                    ->color('gray')
                    ->visible($editable)
                    ->action(fn (ProjectFormField $f) => $f->update(['active' => ! $f->active])),
                DeleteAction::make()
                    ->visible(fn (ProjectFormField $f) => $editable && ! $this->manager()->isFieldPublished($f))
                    ->before(fn (ProjectFormField $record) => $this->guard(fn () => $this->manager()->assertFieldDeletable($record))),
            ])
            ->emptyStateHeading('Sem perguntas')
            ->emptyStateDescription($editable ? 'Adicione a primeira pergunta.' : null);
    }

    // ================================================================== conversões

    /** Mostra uma regra de negócio violada e interrompe a ação. */
    private function guard(callable $check): void
    {
        try {
            $check();
        } catch (ProjectRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw new Halt;
        }
    }

    /** Modelo → formulário (condição simples em campos editáveis). */
    private function toForm(array $data): array
    {
        $default = $data['config']['default'] ?? null;
        unset($data['config']['default']);
        if ($default !== null) {
            $labelOf = fn ($value) => collect($data['options'] ?? [])->firstWhere('value', (string) $value)['label'] ?? null;
            match ($data['type'] instanceof FieldType ? $data['type']->value : $data['type']) {
                'single_select' => $data['default_choice'] = $labelOf($default),
                'multi_select' => $data['default_choices'] = array_values(array_filter(array_map($labelOf, (array) $default))),
                'boolean' => $data['default_bool'] = $default ? 'true' : 'false',
                'rating' => $data['default_rating'] = (string) $default,
                'counter', 'integer', 'decimal', 'slider' => $data['default_number'] = (string) $default,
                default => $data['default_text'] = (string) $default,
            };
        }

        $logic = $data['conditional_logic'] ?? null;
        $rules = $logic['all'] ?? $logic['any'] ?? [];

        if ($logic && (count($rules) !== 1 || isset($rules[0]['all']) || isset($rules[0]['any']) || isset($logic['any']))) {
            $data['show_if_advanced'] = true;

            return $data;
        }

        if (($rule = $rules[0] ?? null) && $this->isNumberSource($rule['field'] ?? null)) {
            $data['show_if_field'] = $rule['field'];
            $data['show_if_op'] = in_array($rule['op'], ['gt', 'gte', 'eq', 'lt', 'lte', 'filled'], true) ? $rule['op'] : 'gt';
            $data['show_if_number'] = $rule['value'] ?? null;

            return $data;
        }

        if ($rule = $rules[0] ?? null) {
            $data['show_if_field'] = $rule['field'];
            $data['show_if_op'] = match ($rule['op']) {
                'neq', 'not_in' => 'is_not',
                'filled' => 'filled',
                default => 'is',
            };
            $data['show_if_values'] = array_map(
                fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v,
                (array) ($rule['value'] ?? []),
            );
        }

        return $data;
    }

    /** Formulário → modelo. */
    private function toModel(array $data, ?ProjectFormField $record): array
    {
        $project = $this->project();

        // chave interna e ordem só na criação
        if (! $record) {
            $data['form'] = static::$formKind;
            $data['field_key'] = $this->manager()->makeFieldKey($project, $data['label'], static::$formKind);
            $data['order'] = (int) $project->formFieldsOf(static::$formKind)->max('order') + 10;
            $data['active'] = true;
        }

        $data['section_key'] = $project->formFieldsOf(static::$formKind)->where('section_label', $data['section_label'])->value('section_key')
            ?? (Str::of(Str::ascii($data['section_label']))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value() ?: 'geral');

        $type = $data['type'] ?? $record?->type->value;
        $data['required'] = $type !== FieldType::Note->value && (bool) ($data['required'] ?? false);

        if (in_array($type, [FieldType::SingleSelect->value, FieldType::MultiSelect->value], true)) {
            $used = [];
            $data['options'] = collect($data['options'] ?? [])->map(function ($o) use (&$used) {
                $value = trim((string) ($o['value'] ?? '')) ?: (Str::of(Str::ascii($o['label']))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value() ?: 'opcao');
                $base = $value;
                for ($i = 2; in_array($value, $used, true); $i++) {
                    $value = "{$base}_{$i}";
                }
                $used[] = $value;

                return array_filter(['value' => $value, 'label' => $o['label'], 'hidden' => ! empty($o['hidden']) ?: null]);
            })->values()->all();
        } else {
            $data['options'] = null;
        }

        $config = collect($data['config'] ?? [])
            ->except('default')
            ->reject(fn ($v) => $v === null || $v === '')
            ->map(fn ($v, $k) => in_array($k, ['unit', 'low_label', 'high_label'], true) ? $v : $v + 0)
            ->all();
        $default = $data['required'] ? $this->customDefault($type, $data) : null;
        if ($default !== null) {
            $config['default'] = $default;
        }
        $data['config'] = $config ?: null;

        if (empty($data['show_if_advanced'])) {
            $data['conditional_logic'] = $this->buildLogic($data);
        } else {
            unset($data['conditional_logic']); // mantém a existente
        }

        unset($data['show_if_field'], $data['show_if_op'], $data['show_if_values'], $data['show_if_number'], $data['show_if_advanced'],
            $data['default_choice'], $data['default_choices'], $data['default_bool'], $data['default_rating'], $data['default_number'], $data['default_text']);

        return $data;
    }

    /** O valor por omissão escolhido no editor, no formato da resposta (ou null = regra automática). */
    private function customDefault(?string $type, array $data): mixed
    {
        $valueOf = fn (?string $label) => collect($data['options'] ?? [])->firstWhere('label', $label)['value'] ?? null;
        $number = $data['default_number'] ?? null;

        return match ($type) {
            'single_select' => $valueOf($data['default_choice'] ?? null),
            'multi_select' => array_values(array_filter(array_map($valueOf, (array) ($data['default_choices'] ?? [])))) ?: null,
            'boolean' => filled($data['default_bool'] ?? null) ? $data['default_bool'] === 'true' : null,
            'rating' => filled($data['default_rating'] ?? null) ? (int) $data['default_rating'] : null,
            'counter', 'integer', 'decimal', 'slider' => match (true) {
                $number === FieldType::NOT_APPLICABLE => FieldType::NOT_APPLICABLE,
                is_numeric($number) => $number + 0,
                default => null,
            },
            'text', 'long_text', 'phone', 'email' => filled(trim((string) ($data['default_text'] ?? ''))) ? trim($data['default_text']) : null,
            default => null,
        };
    }

    private function buildLogic(array $data): ?array
    {
        $field = $data['show_if_field'] ?? null;
        if (! $field) {
            return null;
        }

        $op = $data['show_if_op'] ?? 'is';
        if ($op === 'filled') {
            return ['all' => [['field' => $field, 'op' => 'filled']]];
        }

        if ($this->isNumberSource($field)) {
            $n = $data['show_if_number'] ?? 0;
            $n = is_numeric($n) ? $n + 0 : 0; // "0" → 0, "2.5" → 2.5: a app compara números

            return ['all' => [['field' => $field, 'op' => in_array($op, ['gt', 'gte', 'eq', 'lt', 'lte'], true) ? $op : 'gt', 'value' => $n]]];
        }

        $type = $this->project()->formFieldsOf(static::$formKind)->where('field_key', $field)->value('type'); // já vem convertido pelo cast
        $isBool = ($type instanceof FieldType ? $type : FieldType::tryFrom((string) $type)) === FieldType::Boolean;
        $values = array_map(fn ($v) => $isBool ? $v === 'true' : (string) $v, $data['show_if_values'] ?? []);

        $rule = count($values) === 1
            ? ['field' => $field, 'op' => $op === 'is' ? 'eq' : 'neq', 'value' => $values[0]]
            : ['field' => $field, 'op' => $op === 'is' ? 'in' : 'not_in', 'value' => $values];

        return ['all' => [$rule]];
    }
}
