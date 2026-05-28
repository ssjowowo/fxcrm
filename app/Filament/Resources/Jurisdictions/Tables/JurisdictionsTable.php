<?php

namespace App\Filament\Resources\Jurisdictions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class JurisdictionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->emptyStateHeading('No jurisdictions yet')
            ->emptyStateDescription('Group ISO countries into regulatory regions for this brand.')
            ->columns([
                TextColumn::make('code')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('display_name')
                    ->searchable(),
                TextColumn::make('country_jurisdictions_count')
                    ->counts('countryJurisdictions')
                    ->badge()
                    ->label('Mapped countries'),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
