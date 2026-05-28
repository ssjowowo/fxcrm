<?php

namespace App\Filament\Resources\AddressValidationConfigurations\Schemas;

use App\Models\AddressValidationConfiguration;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AddressValidationConfigurationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Provider')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand'),
                        TextEntry::make('provider_code')->label('Provider'),
                        TextEntry::make('display_name'),
                        IconEntry::make('is_active')->boolean(),
                    ]),

                Section::make('Credentials & settings')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('credentials_encrypted_json')
                            ->label('Credentials')
                            ->formatStateUsing(fn ($state) => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                : '—')
                            ->columnSpanFull(),
                        TextEntry::make('settings_json')
                            ->label('Settings')
                            ->formatStateUsing(fn ($state) => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                : '—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Record')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_at')->dateTime()->placeholder('—'),
                        TextEntry::make('updated_at')->dateTime()->placeholder('—'),
                        TextEntry::make('deleted_at')->dateTime()->placeholder('—')
                            ->visible(fn (AddressValidationConfiguration $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
