<?php

namespace App\Filament\Widgets;

use App\Models\Reminder;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MyReminders extends TableWidget
{
    protected static ?string $heading = 'My open reminders';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->check();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Reminder::query()
                ->where('assigned_to_user_id', auth()->id())
                ->whereNull('completed_at')
                ->orderBy('due_at', 'asc')
                ->limit(10))
            ->paginated(false)
            ->emptyStateHeading('No open reminders assigned to you.')
            ->columns([
                TextColumn::make('body')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (string $state, Reminder $r) => class_basename($state)." #{$r->subject_id}"),
                TextColumn::make('due_at')
                    ->dateTime()
                    ->sortable()
                    ->color(fn (Reminder $r) => $r->is_overdue ? 'danger' : null),
            ])
            ->recordActions([
                Action::make('complete')
                    ->label('Complete')
                    ->icon('heroicon-o-check')
                    ->action(function (Reminder $record): void {
                        $record->update([
                            'completed_at' => now(),
                            'completed_by_user_id' => auth()->id(),
                        ]);
                        Notification::make()->title('Reminder completed')->success()->send();
                    }),
            ]);
    }
}
