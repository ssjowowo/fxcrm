<?php

namespace App\Filament\Resources\Teams\Schemas;

use App\Models\Team;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeamInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Team')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')
                            ->label('Brand')
                            ->placeholder('—'),
                        TextEntry::make('name'),
                        IconEntry::make('is_active')
                            ->boolean(),
                        TextEntry::make('description')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                Section::make('Members')
                    ->description('Users assigned to this team.')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('users.name')
                            ->label('Members')
                            ->badge()
                            ->listWithLineBreaks()
                            ->placeholder('—')
                            ->columnSpanFull(),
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
                            ->visible(fn (Team $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
