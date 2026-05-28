<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Models\Client;
use App\Models\Lead;
use App\Models\User;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskForm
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
                Hidden::make('status')->default('todo'),

                Section::make('Task')
                    ->description('What needs to be done and who it relates to.')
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
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('body')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Assignment & priority')
                    ->columns(2)
                    ->schema([
                        Select::make('priority')
                            ->options([
                                'low' => 'Low',
                                'normal' => 'Normal',
                                'high' => 'High',
                                'urgent' => 'Urgent',
                            ])
                            ->default('normal')
                            ->required(),
                        Select::make('assigned_to_user_id')
                            ->label('Assigned to')
                            ->relationship('assignedTo', 'name')
                            ->default(fn () => auth()->id())
                            ->searchable(),
                    ]),

                Section::make('Scheduling')
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('due_at'),
                    ]),
            ]);
    }
}
