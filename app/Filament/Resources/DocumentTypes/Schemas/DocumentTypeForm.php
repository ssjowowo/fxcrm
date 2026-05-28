<?php

namespace App\Filament\Resources\DocumentTypes\Schemas;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class DocumentTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Document type')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->required()
                            ->maxLength(64)
                            ->regex('/^[a-z][a-z0-9_]*$/')
                            ->helperText('snake_case identifier, e.g. passport.')
                            ->disabledOn('edit'),
                        TextInput::make('name.en')
                            ->label('Name (EN)')
                            ->required(),
                        Textarea::make('description.en')
                            ->label('Description (EN)')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Upload constraints')
                    ->columns(2)
                    ->schema([
                        TagsInput::make('allowed_mime_types_json')
                            ->label('Allowed MIME types')
                            ->placeholder('application/pdf')
                            ->helperText('Leave empty to allow any file type.')
                            ->columnSpanFull(),
                        TextInput::make('max_size_bytes')
                            ->label('Max size (bytes)')
                            ->numeric()
                            ->required()
                            ->default(10485760)
                            ->helperText('10485760 = 10 MB.'),
                        Toggle::make('requires_expiry')
                            ->live()
                            ->inline(false),
                        TextInput::make('expiry_warning_days')
                            ->label('Expiry warning (days)')
                            ->numeric()
                            ->visible(fn (Get $get): bool => (bool) $get('requires_expiry'))
                            ->helperText('Days before expiry to start warning.'),
                    ]),
            ]);
    }
}
