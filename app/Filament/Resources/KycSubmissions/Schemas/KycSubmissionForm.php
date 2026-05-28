<?php

namespace App\Filament\Resources\KycSubmissions\Schemas;

use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KycSubmissionForm
{
    private const STATUSES = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Submission')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->required(),
                        Select::make('client_id')
                            ->relationship('client', 'email')
                            ->searchable()
                            ->required(),
                        Select::make('kyc_configuration_id')
                            ->label('Configuration')
                            ->relationship('configuration', 'provider_code')
                            ->searchable(),
                        TextInput::make('external_request_id'),
                        Select::make('status')
                            ->options(self::STATUSES)
                            ->default('pending')
                            ->required(),
                        DateTimePicker::make('finalized_at'),
                    ]),

                Section::make('Raw result')
                    ->description('The provider\'s raw response. Stored encrypted at rest.')
                    ->collapsed()
                    ->schema([
                        CodeEditor::make('raw_result_encrypted_json')
                            ->label('')
                            ->language(Language::Json)
                            ->formatStateUsing(fn ($state): string => filled($state)
                                ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                                : '')
                            ->dehydrateStateUsing(fn (?string $state) => filled($state) ? json_decode($state, true) : null)
                            ->rule(fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                                if (blank($value)) {
                                    return;
                                }
                                $decoded = json_decode($value, true);
                                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                                    $fail('Raw result must be a valid JSON object.');
                                }
                            }),
                    ]),
            ]);
    }
}
