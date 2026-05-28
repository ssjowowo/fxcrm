<?php

namespace App\Filament\Resources\ModelLayouts\Tables;

use App\Filament\Pages\LayoutBuilder;
use App\Models\ModelLayout;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ModelLayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(fn (ModelLayout $record): string => self::builderUrlFor($record))
            ->columns([
                TextColumn::make('brand.name')
                    ->placeholder('Global default')
                    ->searchable(),
                TextColumn::make('model_type')
                    ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '—')
                    ->searchable(),
                TextColumn::make('context')
                    ->badge(),
                TextColumn::make('role')
                    ->placeholder('All roles')
                    ->searchable(),
                IconColumn::make('is_default')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('openInBuilder')
                    ->label('Open in builder')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (ModelLayout $record) => self::builderUrlFor($record)),
                DeleteAction::make()
                    ->visible(fn (ModelLayout $record) => ! $record->trashed() && ! $record->is_default),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    private static function builderUrlFor(ModelLayout $record): string
    {
        return LayoutBuilder::getUrl([
            'model' => $record->model_type,
            'context' => $record->context,
            'role' => $record->role ?? '',
        ]);
    }
}
