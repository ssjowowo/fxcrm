<?php

namespace App\Filament\Resources\KycSubmissions\Schemas;

use App\Models\KycSubmission;
use App\States\KycSubmission\KycState;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KycSubmissionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Submission')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand'),
                        TextEntry::make('client.email')->label('Client')->placeholder('—'),
                        TextEntry::make('configuration.provider_code')->label('Provider')->placeholder('—'),
                        TextEntry::make('external_request_id')->label('External request ID')->placeholder('—'),
                        TextEntry::make('status')
                            ->badge()
                            ->state(fn (KycSubmission $record): string => $record->status instanceof KycState ? $record->status->label() : (string) $record->status)
                            ->color(fn (KycSubmission $record): string => $record->status instanceof KycState ? $record->status->color() : 'gray'),
                        TextEntry::make('finalized_at')->dateTime()->placeholder('—'),
                    ]),

                Section::make('Record')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_at')->dateTime()->placeholder('—'),
                        TextEntry::make('updated_at')->dateTime()->placeholder('—'),
                    ]),
            ]);
    }
}
