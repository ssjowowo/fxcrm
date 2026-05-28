<?php

namespace App\Filament\Resources\ModelLayouts\Schemas;

use App\Models\ModelLayout;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ModelLayoutInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Layout')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand')->placeholder('—'),
                        TextEntry::make('model_type'),
                        TextEntry::make('context')->badge(),
                        TextEntry::make('role')->placeholder('—'),
                        IconEntry::make('is_default')->boolean(),
                    ]),

                Section::make('Definition')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('schema_json')
                            ->label('Schema')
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
                            ->visible(fn (ModelLayout $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
