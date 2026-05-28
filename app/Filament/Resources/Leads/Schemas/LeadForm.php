<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Models\User;
use App\Support\CountryAddressFormatService;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class LeadForm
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
                        TextInput::make('first_name')->maxLength(80),
                        TextInput::make('last_name')->maxLength(80),
                        TextInput::make('email')->email()->unique(ignoreRecord: true)->maxLength(255),
                        TextInput::make('phone')->tel()->maxLength(40),
                        Select::make('assigned_user_id')
                            ->label('Assigned user')
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable(),
                        Select::make('team_id')
                            ->label('Team')
                            ->relationship('team', 'name')
                            ->searchable()
                            ->preload(),
                    ]),
                Section::make('Address')
                    ->columnSpanFull()
                    ->schema([
                        Select::make('country_code')
                            ->label('Country')
                            ->options(self::countryOptions())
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
                            ->options(self::countryOptions())
                            ->multiple()
                            ->searchable(),
                        Toggle::make('is_us_tax_resident')->inline(false),
                    ]),
                Section::make('Attribution')
                    ->description('Captured by the JS tracker at registration; read-only.')
                    ->columns(2)
                    ->columnSpanFull()
                    ->visibleOn('edit')
                    ->schema([
                        \Filament\Forms\Components\Placeholder::make('utm_source')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->utm_source ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('utm_medium')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->utm_medium ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('utm_campaign')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->utm_campaign ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('utm_content')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->utm_content ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('utm_term')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->utm_term ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('captured_at')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->captured_at?->diffForHumans() ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('referrer')
                            ->columnSpanFull()
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->referrer ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('landing_page')
                            ->columnSpanFull()
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->landing_page ?? '—'),
                        \Filament\Forms\Components\Placeholder::make('ip_hash')
                            ->label('IP (hashed)')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->ip_hash
                                ? substr($record->attributions()->latest('captured_at')->first()->ip_hash, 0, 12).'…'
                                : '—'),
                        \Filament\Forms\Components\Placeholder::make('cookie_id_hash')
                            ->label('Cookie ID (hashed)')
                            ->content(fn (?\App\Models\Lead $record) => $record?->attributions()->latest('captured_at')->first()?->cookie_id_hash
                                ? substr($record->attributions()->latest('captured_at')->first()->cookie_id_hash, 0, 12).'…'
                                : '—'),
                    ]),
                ...\App\Filament\CustomFields\CustomFieldFormBuilder::sectionsFromLayout(\App\Models\Lead::class),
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

    public static function countryOptions(): array
    {
        return cache()->remember('iso3166.options', 86400, function () {
            $list = (new \League\ISO3166\ISO3166)->all();

            return collect($list)
                ->mapWithKeys(fn ($c) => [$c['alpha2'] => $c['name']])
                ->sort()
                ->all();
        });
    }
}
