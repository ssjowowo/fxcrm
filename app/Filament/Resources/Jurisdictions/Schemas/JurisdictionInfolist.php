<?php

namespace App\Filament\Resources\Jurisdictions\Schemas;

use App\Models\Jurisdiction;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JurisdictionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Definition')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand'),
                        TextEntry::make('code'),
                        TextEntry::make('display_name'),
                        TextEntry::make('description')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Metadata')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('metadata_json')
                            ->label('Metadata')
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
                            ->visible(fn (Jurisdiction $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
