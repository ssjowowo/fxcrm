<?php

namespace App\Filament\Resources\OnboardingFlows\Tables;

use App\Models\OnboardingFlow;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class OnboardingFlowsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->searchable()->sortable(),
                TextColumn::make('name')->state(fn (OnboardingFlow $r) => $r->label()),
                TextColumn::make('version')->sortable(),
                TextColumn::make('priority')->sortable(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('progress_count')->label('Clients in flow')->counts('progress')->badge(),
            ])
            ->defaultSort('priority', 'desc')
            ->filters([
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ])
            ->emptyStateHeading('No onboarding flows yet')
            ->emptyStateDescription('Define one to route new clients through forms, documents and KYC.');
    }
}
