<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KycSubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'kycSubmissions';

    protected static ?string $title = 'KYC';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-shield-check';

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
                TextColumn::make('configuration.provider_code')->label('Provider')->badge()->placeholder('—'),
                TextColumn::make('external_request_id')->label('External ref')->limit(24)->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state->label())
                    ->color(fn ($state) => $state->color()),
                TextColumn::make('finalized_at')->since()->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->recordAction('view')
            ->recordActions([
                ViewAction::make()->infolist([
                    TextEntry::make('configuration.provider_code')->label('Provider')->badge()->placeholder('—'),
                    TextEntry::make('external_request_id')->label('External ref')->placeholder('—'),
                    TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => $state->label())->color(fn ($state) => $state->color()),
                    TextEntry::make('finalized_at')->dateTime()->placeholder('—'),
                    TextEntry::make('created_at')->dateTime(),
                ]),
            ])
            ->emptyStateHeading('No KYC submissions yet');
    }
}
