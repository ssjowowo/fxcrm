<?php

namespace App\Filament\Widgets;

use App\Models\Task;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class MyTasks extends TableWidget
{
    protected static ?string $heading = 'My open tasks';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->check();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Task::query()
                ->where('assigned_to_user_id', auth()->id())
                ->whereNotIn('status', ['done', 'cancelled'])
                ->orderBy('priority', 'desc')
                ->orderBy('due_at', 'asc')
                ->limit(10))
            ->paginated(false)
            ->emptyStateHeading('No open tasks assigned to you.')
            ->columns([
                TextColumn::make('title')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (string $state, Task $r) => class_basename($state)." #{$r->subject_id}"),
                TextColumn::make('priority')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'urgent' => 'danger',
                        'high' => 'warning',
                        'normal' => 'info',
                        'low' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('due_at')
                    ->dateTime()
                    ->sortable()
                    ->color(fn (Task $r) => $r->is_overdue ? 'danger' : null),
            ])
            ->recordActions([
                Action::make('markDone')
                    ->label('Mark done')
                    ->icon('heroicon-o-check')
                    ->action(function (Task $record): void {
                        try {
                            $record->transitionTo($record->status === 'todo' ? 'in_progress' : 'done');
                            if ($record->status === 'in_progress') {
                                $record->transitionTo('done');
                            }
                            Notification::make()->title('Task completed')->success()->send();
                        } catch (\DomainException $e) {
                            Notification::make()->title('Cannot transition')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }
}
