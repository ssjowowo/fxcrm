<?php

namespace App\Filament\Resources\Calls\Schemas;

use App\Models\Client;
use App\Models\Lead;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CallForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Hidden::make('agent_user_id')
                    ->default(fn () => auth()->id())
                    ->dehydrateStateUsing(fn ($state) => $state ?: auth()->id()),
                Hidden::make('brand_id')
                    ->default(fn () => filament()->getTenant()?->getKey()),

                Section::make('Call')
                    ->description('Who the call is attached to and how it was placed.')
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
                        Select::make('direction')
                            ->options(['inbound' => 'Inbound', 'outbound' => 'Outbound'])
                            ->required(),
                        Select::make('outcome')
                            ->options([
                                'connected' => 'Connected',
                                'voicemail' => 'Voicemail',
                                'no_answer' => 'No answer',
                                'wrong_number' => 'Wrong number',
                                'do_not_call_request' => 'Do not call request',
                                'other' => 'Other',
                            ])
                            ->required(),
                    ]),

                Section::make('Timing')
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('started_at')
                            ->default(fn () => now())
                            ->required(),
                        DateTimePicker::make('ended_at'),
                    ]),

                Section::make('Notes & recording')
                    ->columns(2)
                    ->schema([
                        RichEditor::make('summary')
                            ->columnSpanFull(),
                        SpatieMediaLibraryFileUpload::make('recording')
                            ->label('Recording')
                            ->collection('recordings')
                            ->acceptedFileTypes(['audio/mpeg', 'audio/wav', 'audio/webm', 'audio/x-m4a', 'audio/mp4'])
                            ->maxSize(50_000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
