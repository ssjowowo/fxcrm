<?php

namespace App\Filament\Resources\Notes\Schemas;

use App\Models\Client;
use App\Models\Lead;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class NoteForm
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
                Hidden::make('pinned_at'),

                Section::make('Note')
                    ->description('Free-form note attached to a lead or client.')
                    ->columns(2)
                    ->schema([
                        MorphToSelect::make('subject')
                            ->label('Attached to')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull()
                            ->types([
                                MorphToSelect\Type::make(Lead::class)
                                    ->titleAttribute('email')
                                    ->label('Lead'),
                                MorphToSelect\Type::make(Client::class)
                                    ->titleAttribute('email')
                                    ->label('Client'),
                            ]),
                        RichEditor::make('body')
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('pinned')
                            ->label('Pin to top of timeline')
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (Set $set, $state) => $set('pinned_at', $state ? now() : null))
                            ->default(fn ($record) => filled($record?->pinned_at))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
