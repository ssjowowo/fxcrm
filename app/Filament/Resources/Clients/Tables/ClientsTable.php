<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Models\Client;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use STS\FilamentImpersonate\Actions\Impersonate;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No clients yet')
            ->emptyStateDescription('Convert leads from the Leads page to create clients.')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->state(fn (Client $r) => $r->full_name)
                    ->searchable(['first_name', 'last_name']),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('country_code')
                    ->badge()
                    ->color('info'),
                TextColumn::make('verification_level')
                    ->label('Verification')
                    ->placeholder('—')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('lead_source')
                    ->label('Source')
                    ->state(fn (Client $r) => $r->lead?->attributions()->latest('captured_at')->first()?->utm_source ?? '—')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('locale')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('two_factor_enabled')
                    ->label('2FA')
                    ->boolean(),
                TextColumn::make('assignedUser.name')
                    ->label('Assigned')
                    ->toggleable(),
                TextColumn::make('team.name')
                    ->label('Team')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('last_login_at')
                    ->label('Last login')
                    ->since()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('team')
                    ->relationship('team', 'name')
                    ->searchable()
                    ->preload(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Impersonate::make()
                    ->label('Open as client')
                    ->visible(fn () => auth()->user()?->can('user.impersonate') ?? false)
                    ->guard('portal')
                    ->redirectTo(fn () => filament()->getPanel('portal')->getUrl()),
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
