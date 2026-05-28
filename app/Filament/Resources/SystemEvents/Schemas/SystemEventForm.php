<?php

namespace App\Filament\Resources\SystemEvents\Schemas;

use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SystemEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Event')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->required(),
                        TextInput::make('event_code')
                            ->required(),
                        TextInput::make('subject_type')
                            ->required(),
                        TextInput::make('subject_id')
                            ->label('Subject ID')
                            ->numeric()
                            ->required(),
                        Select::make('actor_user_id')
                            ->label('Actor')
                            ->relationship('actor', 'name')
                            ->searchable(),
                        DateTimePicker::make('occurred_at')
                            ->required(),
                    ]),

                Section::make('Context')
                    ->columns(2)
                    ->schema([
                        CodeEditor::make('context_json')
                            ->label('Context (JSON)')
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
                                    $fail('Must be valid JSON.');
                                }
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
