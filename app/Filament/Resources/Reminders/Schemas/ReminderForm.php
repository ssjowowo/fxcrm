<?php

namespace App\Filament\Resources\Reminders\Schemas;

use App\Models\Client;
use App\Models\Lead;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ReminderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Hidden::make('created_by_user_id')
                    ->default(fn () => auth()->id())
                    ->dehydrateStateUsing(fn ($state) => $state ?: auth()->id()),
                Hidden::make('brand_id')
                    ->default(fn () => filament()->getTenant()?->getKey()),

                Section::make('Reminder')
                    ->description('What to be reminded about and who it relates to.')
                    ->columns(2)
                    ->schema([
                        MorphToSelect::make('subject')
                            ->label('Attached to')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull()
                            ->types([
                                MorphToSelect\Type::make(Lead::class)->titleAttribute('email')->label('Lead'),
                                MorphToSelect\Type::make(Client::class)->titleAttribute('email')->label('Client'),
                            ]),
                        Textarea::make('body')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Schedule')
                    ->columns(2)
                    ->schema([
                        Select::make('assigned_to_user_id')
                            ->label('Assigned to')
                            ->relationship('assignedTo', 'name')
                            ->default(fn () => auth()->id())
                            ->searchable(),
                        DateTimePicker::make('due_at')
                            ->required(),
                    ]),
            ]);
    }
}
