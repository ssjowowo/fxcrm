<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use STS\FilamentImpersonate\Actions\Impersonate;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('locale')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('two_factor_enabled')
                    ->label('2FA')
                    ->boolean(),
                TextColumn::make('brands_count')
                    ->counts('brands')
                    ->badge()
                    ->color('primary')
                    ->label('Brands'),
                TextColumn::make('teams_count')
                    ->counts('teams')
                    ->badge()
                    ->color('warning')
                    ->label('Teams'),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('brands')
                    ->relationship('brands', 'name')
                    ->multiple(),
                TernaryFilter::make('two_factor_enabled')
                    ->label('2FA enabled'),
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->label('Role'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Impersonate::make()
                    ->visible(fn () => auth()->user()?->can('user.impersonate') ?? false),
                Action::make('forceLogout')
                    ->label('Force logout')
                    ->icon(Heroicon::ArrowRightStartOnRectangle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->tokens()?->delete();
                        Notification::make()
                            ->title('Sessions invalidated')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('assignToBrand')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->schema([
                            Select::make('brand_id')
                                ->relationship('brand', 'name')
                                ->options(\App\Models\Brand::query()->orderBy('name')->pluck('name', 'id'))
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            foreach ($records as $user) {
                                $user->brands()->syncWithoutDetaching([$data['brand_id']]);
                            }
                        }),
                    BulkAction::make('assignToTeam')
                        ->icon(Heroicon::OutlinedUserGroup)
                        ->schema([
                            Select::make('team_id')
                                ->options(\App\Models\Team::query()->orderBy('name')->pluck('name', 'id'))
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            foreach ($records as $user) {
                                $user->teams()->syncWithoutDetaching([$data['team_id']]);
                            }
                        }),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
