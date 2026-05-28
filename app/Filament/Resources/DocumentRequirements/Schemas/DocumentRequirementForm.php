<?php

namespace App\Filament\Resources\DocumentRequirements\Schemas;

use App\Filament\Forms\Components\RuleBuilder;
use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentRequirementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Requirement')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->required(),
                        Select::make('subject_type')
                            ->label('Subject')
                            ->options([
                                Client::class => 'Client',
                                Lead::class => 'Lead',
                            ])
                            ->default(Client::class)
                            ->required(),
                        Select::make('document_type_id')
                            ->relationship('documentType', 'code')
                            ->searchable()
                            ->required(),
                        Select::make('purpose')
                            ->options(array_combine(Document::PURPOSES, Document::PURPOSES))
                            ->required(),
                    ]),

                Section::make('Rules')
                    ->description('When this condition matches, the document becomes required. Leave empty to always require it.')
                    ->schema([
                        RuleBuilder::make('rules_json')
                            ->label('')
                            ->forSubject(Client::class),
                    ]),
            ]);
    }
}
