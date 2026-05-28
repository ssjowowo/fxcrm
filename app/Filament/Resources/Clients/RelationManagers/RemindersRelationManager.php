<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Models\Reminder;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RemindersRelationManager extends RelationManager
{
    protected static string $relationship = 'reminders';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-bell';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('created_by_user_id')->default(fn () => auth()->id()),
                Hidden::make('brand_id')->default(fn () => filament()->getTenant()?->getKey()),
                Select::make('assigned_to_user_id')
                    ->label('Assigned to')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => auth()->id())
                    ->searchable(),
                DateTimePicker::make('due_at')->required(),
                Textarea::make('body')->required()->rows(3)->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_at', 'asc')
            ->columns([
                TextColumn::make('body')->limit(80)->wrap(),
                TextColumn::make('assignedTo.name')->label('Assigned')->toggleable(),
                TextColumn::make('due_at')->dateTime()->sortable()
                    ->color(fn (Reminder $r) => $r->is_overdue ? 'danger' : null),
                TextColumn::make('completed_at')->since()->placeholder('—')->toggleable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                Action::make('complete')
                    ->label('Complete')
                    ->icon('heroicon-o-check')
                    ->visible(fn (Reminder $r) => $r->completed_at === null)
                    ->action(function (Reminder $record): void {
                        $record->update([
                            'completed_at' => now(),
                            'completed_by_user_id' => auth()->id(),
                        ]);
                        Notification::make()->title('Reminder completed')->success()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
