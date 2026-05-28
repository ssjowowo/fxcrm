<?php

namespace App\Filament\Resources\Calls\Schemas;

use App\Models\Call;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CallInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Call')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand'),
                        TextEntry::make('agent.name')->label('Agent')->placeholder('—'),
                        TextEntry::make('subject_type')->label('Attached to type'),
                        TextEntry::make('subject_id')->label('Attached to ID')->numeric(),
                        TextEntry::make('direction')->badge(),
                        TextEntry::make('outcome')->badge(),
                    ]),

                Section::make('Timing')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('started_at')->dateTime(),
                        TextEntry::make('ended_at')->dateTime()->placeholder('—'),
                    ]),

                Section::make('Notes & recording')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('summary')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('recording_media_uuid')->label('Recording')->placeholder('—'),
                    ]),

                Section::make('Record')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_at')->dateTime()->placeholder('—'),
                        TextEntry::make('updated_at')->dateTime()->placeholder('—'),
                        TextEntry::make('deleted_at')->dateTime()
                            ->visible(fn (Call $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
