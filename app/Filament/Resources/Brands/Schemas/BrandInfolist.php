<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Models\Brand;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BrandInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identity')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('slug')->copyable(),
                        TextEntry::make('name'),
                    ]),
                Section::make('Localization')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('default_locale')->badge()->color('info'),
                        TextEntry::make('enabled_locales_json')
                            ->label('Enabled locales')
                            ->badge()
                            ->state(fn (Brand $record) => $record->enabled_locales_json ?? []),
                    ]),
                Section::make('Status')
                    ->columns(3)
                    ->schema([
                        IconEntry::make('is_active')->boolean(),
                        TextEntry::make('created_at')->since(),
                        TextEntry::make('updated_at')->since(),
                    ]),
                Section::make('Counts')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('users_count')
                            ->label('Users')
                            ->badge()
                            ->color('primary')
                            ->state(fn (Brand $record) => $record->users()->count()),
                        TextEntry::make('teams_count')
                            ->label('Teams')
                            ->badge()
                            ->color('warning')
                            ->state(fn (Brand $record) => $record->teams()->count()),
                        TextEntry::make('jurisdictions_count')
                            ->label('Jurisdictions')
                            ->badge()
                            ->color('info')
                            ->state(fn (Brand $record) => $record->jurisdictions()->count()),
                    ]),
            ]);
    }
}
