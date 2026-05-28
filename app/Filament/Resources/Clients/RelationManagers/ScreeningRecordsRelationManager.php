<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ScreeningRecordsRelationManager extends RelationManager
{
    protected static string $relationship = 'screeningRecords';

    protected static ?string $title = 'Screening';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-shield-exclamation';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('screening_type')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                TextColumn::make('data_source')->badge()->color('gray'),
                TextColumn::make('match_count')->label('Matches')->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success'),
                TextColumn::make('highest_match_confidence')->label('Top score')
                    ->formatStateUsing(fn ($state) => $state > 0 ? number_format((float) $state, 0).'%' : '—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                TextColumn::make('screened_at')->since()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->recordAction('view')
            ->recordActions([
                ViewAction::make()->infolist([
                    TextEntry::make('screening_type')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                    TextEntry::make('data_source')->badge()->color('gray'),
                    TextEntry::make('provider_code')->badge(),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                    TextEntry::make('match_count')->label('Matches'),
                    TextEntry::make('highest_match_confidence')->label('Top score')
                        ->formatStateUsing(fn ($state) => $state > 0 ? number_format((float) $state, 0).'%' : '—'),
                    TextEntry::make('screened_at')->dateTime()->placeholder('—'),
                    RepeatableEntry::make('matches')
                        ->columnSpanFull()
                        ->schema([
                            TextEntry::make('listed_entity_name')->label('Entity'),
                            TextEntry::make('listed_entity_source')->label('Source')->badge(),
                            TextEntry::make('match_confidence')->label('Confidence')->formatStateUsing(fn ($state) => number_format((float) $state, 0).'%'),
                            TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                        ])
                        ->columns(4),
                ]),
            ])
            ->emptyStateHeading('No screening records yet');
    }
}
