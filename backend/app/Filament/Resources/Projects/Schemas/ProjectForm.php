<?php

namespace App\Filament\Resources\Projects\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ...self::dataSections(),
            self::settingsSection(),
        ]);
    }

    /** Usado também no passo 1 do assistente "Novo projeto". */
    public static function dataSections(): array
    {
        return [
            Section::make('Identificação')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nome do projeto')
                        ->placeholder('São Vicente — Levantamento de Contentores 2026')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    TextInput::make('code_prefix')
                        ->label('Prefixo dos códigos')
                        ->helperText('Ex: SV → registos SV-2026-000124')
                        ->required()
                        ->regex('/^[A-Za-z]{2,6}$/')
                        ->validationMessages(['regex' => 'Use 2 a 6 letras.'])
                        ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                        ->dehydrateStateUsing(fn (?string $state) => strtoupper((string) $state)),
                    TextInput::make('client')->label('Cliente')->maxLength(255),
                    Textarea::make('description')->label('Descrição')->rows(3)->columnSpanFull(),
                ]),
            Section::make('Local e datas')
                ->columns(2)
                ->schema([
                    TextInput::make('country')->label('País')->maxLength(255),
                    TextInput::make('municipality')->label('Município')->maxLength(255),
                    TextInput::make('location')->label('Local')->placeholder('São Vicente, Madeira')->maxLength(255)->columnSpanFull(),
                    DatePicker::make('start_date')->label('Data de início')->native(false)->displayFormat('d/m/Y'),
                    DatePicker::make('end_date')->label('Data de fim')->native(false)->displayFormat('d/m/Y')->afterOrEqual('start_date'),
                ]),
        ];
    }

    public static function settingsSection(): Section
    {
        return Section::make('Definições de recolha')
            ->description('Aplicam-se na app dos técnicos.')
            ->collapsible()
            ->schema([
                Grid::make(3)->schema([
                    TextInput::make('settings.gps_good_accuracy_m')
                        ->label('GPS "boa" até (m)')->numeric()->minValue(1)->maxValue(100)->default(10),
                    TextInput::make('settings.gps_max_accuracy_m')
                        ->label('GPS "razoável" até (m)')->numeric()->minValue(1)->maxValue(500)->default(25),
                    TextInput::make('settings.max_photos')
                        ->label('Máx. fotografias por registo')->numeric()->minValue(1)->maxValue(30)->default(10),
                ]),
                TextInput::make('settings.duplicate_radius_m')
                    ->label('Aviso de registo duplicado até (m)')
                    ->helperText('Ao guardar, a app avisa se já houver outro registo do projeto a esta distância, e o par aparece '
                        .'em Possíveis duplicados. 0 desliga (ex: vários contentores registados no mesmo ponto).')
                    ->numeric()->integer()->minValue(0)->maxValue(100)->default(10),
                Toggle::make('settings.technicians_see_all_records')
                    ->label('Técnicos veem os registos de toda a equipa (no mapa e na lista)')
                    ->default(true),
            ]);
    }
}
