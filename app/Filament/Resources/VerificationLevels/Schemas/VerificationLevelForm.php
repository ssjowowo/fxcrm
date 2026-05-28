<?php

namespace App\Filament\Resources\VerificationLevels\Schemas;

use App\Models\Document;
use App\Models\DocumentType;
use App\Models\Form;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VerificationLevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Level')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(64)
                            ->regex('/^[a-z][a-z0-9_]*$/')
                            ->helperText('snake_case identifier, e.g. full.')
                            ->disabledOn('edit'),
                        TextInput::make('name.en')
                            ->label('Name (EN)')
                            ->required(),
                        TextInput::make('priority')
                            ->numeric()
                            ->default(0)
                            ->required()
                            ->helperText('Higher priority wins; the highest satisfied level is applied.'),
                    ]),

                Section::make('Requirements')
                    ->description('A client reaches this level once all of these are approved.')
                    ->schema([
                        Repeater::make('required_documents_json')
                            ->label('Required documents')
                            ->addActionLabel('Add document')
                            ->defaultItems(0)
                            ->columns(2)
                            ->schema([
                                Select::make('document_type_code')
                                    ->label('Document type')
                                    ->options(fn (): array => DocumentType::query()->pluck('code', 'code')->all())
                                    ->required(),
                                Select::make('purpose')
                                    ->options(array_combine(Document::PURPOSES, Document::PURPOSES))
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                        Select::make('required_form_codes_json')
                            ->label('Required forms')
                            ->multiple()
                            ->options(fn (): array => Form::query()->where('status', 'published')->pluck('code', 'code')->all())
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
