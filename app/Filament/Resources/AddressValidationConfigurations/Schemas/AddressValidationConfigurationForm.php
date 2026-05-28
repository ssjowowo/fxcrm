<?php

namespace App\Filament\Resources\AddressValidationConfigurations\Schemas;

use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AddressValidationConfigurationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Provider')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->required(),
                        TextInput::make('provider_code')
                            ->label('Provider')
                            ->required(),
                        TextInput::make('display_name')
                            ->required(),
                        Toggle::make('is_active')
                            ->default(true),
                    ]),

                Section::make('Credentials & settings')
                    ->columns(2)
                    ->schema([
                        KeyValue::make('credentials_encrypted_json')
                            ->label('Credentials')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->helperText('Stored encrypted.')
                            ->columnSpanFull(),
                        CodeEditor::make('settings_json')
                            ->label('Settings (JSON)')
                            ->language(Language::Json)
                            ->helperText('Optional provider settings as JSON.')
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
