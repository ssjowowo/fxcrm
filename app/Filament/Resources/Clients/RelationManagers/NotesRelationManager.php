<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-document-text';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('created_by_user_id')->default(fn () => auth()->id()),
                Hidden::make('brand_id')->default(fn () => filament()->getTenant()?->getKey()),
                RichEditor::make('body')->required()->columnSpanFull(),
                Toggle::make('pinned')
                    ->label('Pin')
                    ->dehydrated(false)
                    ->default(fn ($record) => filled($record?->pinned_at))
                    ->afterStateUpdated(fn (Set $set, $state) => $set('pinned_at', $state ? now() : null)),
                Hidden::make('pinned_at'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('pinned_at', 'desc')
            ->columns([
                IconColumn::make('pinned_at')->label('Pinned')->boolean()->trueIcon('heroicon-o-bookmark')->falseIcon(null),
                TextColumn::make('body')->limit(80)->html()->wrap(),
                TextColumn::make('createdBy.name')->label('By')->toggleable(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
