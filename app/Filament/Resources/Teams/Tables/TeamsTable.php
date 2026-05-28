<?php

namespace App\Filament\Resources\Teams\Tables;

use App\Models\Team;
use App\Models\User;
use Filament\Actions\Action;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TeamsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->emptyStateHeading('No teams yet')
            ->emptyStateDescription('Teams scope record access within this brand.')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->limit(60)
                    ->tooltip(fn (Team $record) => $record->description),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('users_count')
                    ->counts('users')
                    ->badge()
                    ->label('Members'),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('manageMembers')
                    ->label('Manage members')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn () => auth()->user()?->can('team.manage_members') ?? false)
                    ->schema([
                        Select::make('user_ids')
                            ->label('Members')
                            ->multiple()
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                            ->preload()
                            ->searchable(),
                    ])
                    ->fillForm(fn (Team $record) => ['user_ids' => $record->users()->pluck('users.id')->all()])
                    ->action(function (Team $record, array $data): void {
                        $record->users()->sync($data['user_ids'] ?? []);
                        Notification::make()->title('Members updated')->success()->send();
                    }),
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
