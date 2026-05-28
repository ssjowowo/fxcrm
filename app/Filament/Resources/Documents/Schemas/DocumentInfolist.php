<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Models\Document;
use App\States\Document\DocumentState;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Document')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand'),
                        TextEntry::make('documentType.code')->label('Document type'),
                        TextEntry::make('subject_type')->label('Subject type'),
                        TextEntry::make('subject_id')->label('Subject ID')->numeric(),
                        TextEntry::make('purpose')->badge(),
                        TextEntry::make('uploaded_at')->dateTime()->placeholder('—'),
                    ]),

                Section::make('Review')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('status')
                            ->badge()
                            ->state(fn (Document $record): string => $record->status instanceof DocumentState ? $record->status->label() : (string) $record->status)
                            ->color(fn (Document $record): string => $record->status instanceof DocumentState ? $record->status->color() : 'gray'),
                        TextEntry::make('reviewed_at')->dateTime()->placeholder('—'),
                        TextEntry::make('reviewedBy.name')->label('Reviewed by')->placeholder('—'),
                        TextEntry::make('rejection_reason')->placeholder('—')->columnSpanFull(),
                    ]),

                Section::make('Validity & versioning')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('expiry_date')->date()->placeholder('—'),
                        TextEntry::make('parentDocument.id')->label('Supersedes document')->placeholder('—'),
                    ]),

                Section::make('Record')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_at')->dateTime()->placeholder('—'),
                        TextEntry::make('updated_at')->dateTime()->placeholder('—'),
                        TextEntry::make('deleted_at')->dateTime()
                            ->visible(fn (Document $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
