<?php

namespace App\Filament\Resources\CustomFields\Schemas;

use App\Filament\Resources\CustomFields\CustomFieldResource;
use App\Models\CustomField;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CustomFieldForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Definition')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(64)
                            ->regex('/^[a-z][a-z0-9_]*$/')
                            ->helperText('snake_case identifier, must be unique within brand × model_type')
                            ->live(onBlur: true)
                            ->disabled(fn (?CustomField $record) => $record !== null)
                            ->rule(fn (?CustomField $record, Get $get) => \Illuminate\Validation\Rule::unique('custom_fields', 'code')
                                ->where('brand_id', filament()->getTenant()?->getKey())
                                ->where('model_type', $get('model_type'))
                                ->ignore($record?->getKey())),
                        Select::make('model_type')
                            ->required()
                            ->options(CustomFieldResource::supportedModels())
                            ->disabled(fn (?CustomField $record) => $record !== null),
                        KeyValue::make('label_translatable_json')
                            ->label('Labels (per locale)')
                            ->required()
                            ->keyLabel('Locale')
                            ->valueLabel('Label')
                            ->default(['en' => ''])
                            ->columnSpanFull(),
                        KeyValue::make('description_translatable_json')
                            ->label('Descriptions (per locale)')
                            ->keyLabel('Locale')
                            ->valueLabel('Description')
                            ->columnSpanFull(),
                    ]),
                Section::make('Type')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('type')
                            ->required()
                            ->options(collect(CustomField::TYPES)->mapWithKeys(fn ($t) => [$t => ucfirst($t)])->all())
                            ->live(),
                        TextInput::make('default_value')
                            ->maxLength(500),
                        // type-specific config
                        Repeater::make('config_json.options')
                            ->label('Options')
                            ->visible(fn (Get $get) => in_array($get('type'), ['select', 'multiselect'], true))
                            ->schema([
                                TextInput::make('value')->required(),
                                TextInput::make('label')->required(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        TextInput::make('config_json.min')
                            ->label('Min')
                            ->visible(fn (Get $get) => in_array($get('type'), ['number', 'date', 'datetime'], true)),
                        TextInput::make('config_json.max')
                            ->label('Max')
                            ->visible(fn (Get $get) => in_array($get('type'), ['number', 'date', 'datetime'], true)),
                        TextInput::make('config_json.placeholder')
                            ->label('Placeholder')
                            ->visible(fn (Get $get) => in_array($get('type'), ['text', 'textarea', 'email', 'phone', 'url'], true)),
                        KeyValue::make('config_json.file_settings')
                            ->label('File settings')
                            ->visible(fn (Get $get) => $get('type') === 'file')
                            ->keyLabel('Setting')
                            ->valueLabel('Value'),
                    ]),
                Section::make('Validation & display')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        KeyValue::make('validation_rules_json')
                            ->label('Extra validation rules')
                            ->keyLabel('Rule')
                            ->valueLabel('Argument')
                            ->helperText('e.g. min=3, max=255, regex=/^.+$/')
                            ->columnSpanFull(),
                        Toggle::make('is_required')->default(false),
                        Toggle::make('is_visible_in_table')->default(false),
                        TextInput::make('section')->required()->default('custom_fields'),
                        Select::make('column_span')
                            ->options([1 => '1 column', 2 => '2 columns'])
                            ->default(2)
                            ->required(),
                        TextInput::make('position')->numeric()->default(0),
                        Toggle::make('is_active')->default(true),
                    ]),
            ]);
    }
}
