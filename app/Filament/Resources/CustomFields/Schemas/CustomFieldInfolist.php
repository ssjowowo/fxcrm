<?php

namespace App\Filament\Resources\CustomFields\Schemas;

use App\Models\CustomField;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomFieldInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Definition')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')
                            ->label('Brand')
                            ->placeholder('—'),
                        TextEntry::make('code'),
                        TextEntry::make('model_type'),
                        KeyValueEntry::make('label_translatable_json')
                            ->label('Labels (per locale)')
                            ->keyLabel('Locale')
                            ->valueLabel('Label')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        KeyValueEntry::make('description_translatable_json')
                            ->label('Descriptions (per locale)')
                            ->keyLabel('Locale')
                            ->valueLabel('Description')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Type')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('type')
                            ->badge(),
                        TextEntry::make('default_value')
                            ->placeholder('—'),
                        KeyValueEntry::make('config_json')
                            ->label('Configuration')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Validation & display')
                    ->columns(2)
                    ->schema([
                        KeyValueEntry::make('validation_rules_json')
                            ->label('Extra validation rules')
                            ->keyLabel('Rule')
                            ->valueLabel('Argument')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        IconEntry::make('is_required')
                            ->boolean(),
                        IconEntry::make('is_visible_in_table')
                            ->boolean(),
                        TextEntry::make('section'),
                        TextEntry::make('column_span')
                            ->numeric(),
                        TextEntry::make('position')
                            ->numeric(),
                        IconEntry::make('is_active')
                            ->boolean(),
                    ]),

                Section::make('Record')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_at')
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('updated_at')
                            ->dateTime()
                            ->placeholder('—'),
                        TextEntry::make('deleted_at')
                            ->dateTime()
                            ->placeholder('—')
                            ->visible(fn (CustomField $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
