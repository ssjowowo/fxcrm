<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentForm
{
    private const STATUSES = [
        'uploaded' => 'Uploaded',
        'under_review' => 'Under review',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'expired' => 'Expired',
        'superseded' => 'Superseded',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Document')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->required(),
                        Select::make('document_type_id')
                            ->relationship('documentType', 'code')
                            ->searchable()
                            ->required(),
                        Select::make('subject_type')
                            ->label('Subject')
                            ->options([
                                Client::class => 'Client',
                                Lead::class => 'Lead',
                            ])
                            ->default(Client::class)
                            ->required(),
                        TextInput::make('subject_id')
                            ->numeric()
                            ->required(),
                        Select::make('purpose')
                            ->options(array_combine(Document::PURPOSES, Document::PURPOSES))
                            ->required(),
                        DateTimePicker::make('uploaded_at'),
                    ]),

                Section::make('Review')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->options(self::STATUSES)
                            ->default('uploaded')
                            ->required(),
                        DateTimePicker::make('reviewed_at'),
                        Select::make('reviewed_by_user_id')
                            ->label('Reviewed by')
                            ->relationship('reviewedBy', 'name')
                            ->searchable(),
                        Textarea::make('rejection_reason')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Validity & versioning')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('expiry_date'),
                        Select::make('parent_document_id')
                            ->label('Supersedes document')
                            ->relationship('parentDocument', 'id'),
                    ]),
            ]);
    }
}
