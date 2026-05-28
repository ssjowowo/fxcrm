<?php

namespace App\Filament\Resources\ModelLayouts\Schemas;

use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ModelLayoutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Layout')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->searchable(),
                        TextInput::make('model_type')
                            ->required(),
                        Select::make('context')
                            ->options(['form' => 'Form', 'table' => 'Table', 'infolist' => 'Infolist'])
                            ->required(),
                        TextInput::make('role'),
                        Toggle::make('is_default'),
                    ]),

                Section::make('Definition')
                    ->description('Layouts are normally edited via the visual builder; this is a fallback editor.')
                    ->columns(2)
                    ->schema([
                        CodeEditor::make('schema_json')
                            ->label('Schema (JSON)')
                            ->language(Language::Json)
                            ->required()
                            ->formatStateUsing(fn ($state): string => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                : '')
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? json_decode($state, true) : null)
                            ->rule(fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                                if (blank($value)) {
                                    return;
                                }
                                $decoded = json_decode($value, true);
                                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                                    $fail('Must be valid JSON.');
                                }
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
