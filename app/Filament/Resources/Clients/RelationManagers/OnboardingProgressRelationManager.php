<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OnboardingProgressRelationManager extends RelationManager
{
    protected static string $relationship = 'onboardingProgress';

    protected static ?string $title = 'Onboarding';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-rocket-launch';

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
                TextColumn::make('flow.code')->label('Flow')->badge(),
                TextColumn::make('current_step_index')->label('Step')->formatStateUsing(fn ($state) => $state + 1),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                TextColumn::make('entered_at')->since()->placeholder('—'),
                TextColumn::make('completed_at')->since()->placeholder('—'),
                TextColumn::make('last_activity_at')->since()->placeholder('—')->toggleable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordAction('view')
            ->recordActions([
                ViewAction::make()->infolist([
                    TextEntry::make('flow.code')->label('Flow')->badge(),
                    TextEntry::make('flow_version_at_entry')->label('Flow version'),
                    TextEntry::make('current_step_index')->label('Step')->formatStateUsing(fn ($state) => $state + 1),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => str_replace('_', ' ', (string) $state)),
                    TextEntry::make('entered_at')->dateTime()->placeholder('—'),
                    TextEntry::make('completed_at')->dateTime()->placeholder('—'),
                    TextEntry::make('last_activity_at')->dateTime()->placeholder('—'),
                    TextEntry::make('completed_steps_json')->label('Completed steps')->badge()->placeholder('—')->columnSpanFull(),
                ]),
            ])
            ->emptyStateHeading('Not in any onboarding flow');
    }
}
