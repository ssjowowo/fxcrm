<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Models\Language;
use App\Models\User;
use App\Support\CountryAddressFormatService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Identity')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('first_name')->required()->maxLength(80),
                        TextInput::make('last_name')->required()->maxLength(80),
                        TextInput::make('email')->email()->required()->unique(ignoreRecord: true)->maxLength(255),
                        TextInput::make('phone')->tel()->maxLength(40),
                        Select::make('locale')
                            ->options(fn () => Language::query()->where('is_active', true)->pluck('name', 'code'))
                            ->required()
                            ->default('en'),
                    ]),
                Section::make('Address')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('country_code')
                            ->label('Country')
                            ->options(LeadForm::countryOptions())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->columnSpanFull(),
                        Grid::make(2)
                            ->visible(fn (Get $get) => filled($get('country_code')))
                            ->schema([
                                TextInput::make('address_line_1')
                                    ->label(fn (Get $get) => self::label($get('country_code'), 'address_line_1')),
                                TextInput::make('address_line_2')
                                    ->label(fn (Get $get) => self::label($get('country_code'), 'address_line_2')),
                                TextInput::make('city')
                                    ->label(fn (Get $get) => self::label($get('country_code'), 'city')),
                                TextInput::make('state_or_region')
                                    ->label(fn (Get $get) => self::label($get('country_code'), 'state_or_region')),
                                TextInput::make('state_or_region_code')
                                    ->label('State/region code'),
                                TextInput::make('postal_code')
                                    ->label(fn (Get $get) => self::label($get('country_code'), 'postal_code')),
                            ]),
                    ]),
                Section::make('Tax residence')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('tax_residence_country_codes_json')
                            ->label('Tax residence countries')
                            ->options(LeadForm::countryOptions())
                            ->multiple()
                            ->searchable(),
                        Toggle::make('is_us_tax_resident')->inline(false),
                    ]),
                Section::make('Assignment')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('assigned_user_id')
                            ->label('Assigned to')
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable(),
                        Select::make('team_id')
                            ->label('Team')
                            ->relationship('team', 'name')
                            ->searchable()
                            ->preload(),
                    ]),
                ...array_filter([
                    \App\Filament\CustomFields\CustomFieldFormBuilder::section(\App\Models\Client::class),
                ]),
            ]);
    }

    private static function label(?string $countryCode, string $fieldCode): string
    {
        $profile = CountryAddressFormatService::formatFor($countryCode);
        foreach ($profile['fields'] as $field) {
            if ($field['code'] === $fieldCode) {
                return $field['label'];
            }
        }

        return ucfirst(str_replace('_', ' ', $fieldCode));
    }
}
