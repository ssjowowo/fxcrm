<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Models\Brand;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BrandForm
{
    public const LOCALES = [
        'en' => 'English',
        'el' => 'Ελληνικά',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'es' => 'Español',
        'it' => 'Italiano',
        'pt' => 'Português',
        'ar' => 'العربية',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Identity')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('slug')
                            ->required()
                            ->maxLength(64)
                            ->alphaDash()
                            ->live(onBlur: true)
                            ->disabled(fn (?Brand $record) => $record !== null)
                            ->unique(ignoreRecord: true),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                    ]),
                Section::make('Localization')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('default_locale')
                            ->options(self::LOCALES)
                            ->default('en')
                            ->required()
                            ->native(false),
                        Select::make('enabled_locales_json')
                            ->label('Enabled locales')
                            ->options(self::LOCALES)
                            ->multiple()
                            ->default(['en'])
                            ->required()
                            ->native(false),
                    ]),
                Section::make('Theme')
                    ->description('Material Design 3 seed colour — drives the tonal palette across both panels.')
                    ->columnSpanFull()
                    ->schema([
                        ColorPicker::make('theme_color')
                            ->label('Brand colour')
                            ->default('#6750A4')
                            ->required()
                            ->helperText('Hex value used as the M3 source colour. Defaults to the M3 baseline purple.')
                            ->rule('regex:/^#[0-9a-fA-F]{6}$/'),
                    ]),
                Section::make('Settings')
                    ->columnSpanFull()
                    ->schema([
                        KeyValue::make('settings_json')
                            ->label('Settings')
                            ->keyLabel('Key')
                            ->valueLabel('Value')
                            ->reorderable(),
                        Toggle::make('is_active')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
