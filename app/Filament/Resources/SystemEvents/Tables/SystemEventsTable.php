<?php

namespace App\Filament\Resources\SystemEvents\Tables;

use App\Models\SystemEvent;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SystemEventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->emptyStateHeading('No system events recorded yet')
            ->columns([
                TextColumn::make('event_code')
                    ->badge()
                    ->color(fn (string $state) => match (true) {
                        str_starts_with($state, 'client.') => 'info',
                        str_starts_with($state, 'lead.') => 'gray',
                        str_starts_with($state, 'lifecycle.') => 'warning',
                        str_starts_with($state, 'note.') => 'gray',
                        str_starts_with($state, 'reminder.') => 'info',
                        str_starts_with($state, 'task.') => 'warning',
                        str_starts_with($state, 'call.') => 'success',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (string $state) => class_basename($state))
                    ->badge()
                    ->color('gray'),
                TextColumn::make('subject_id')
                    ->label('ID')
                    ->numeric(),
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->toggleable(),
                TextColumn::make('occurred_at')
                    ->since()
                    ->sortable()
                    ->tooltip(fn (SystemEvent $r) => $r->occurred_at?->toDateTimeString()),
            ])
            ->filters([
                SelectFilter::make('event_code')
                    ->options(fn () => SystemEvent::query()
                        ->distinct()
                        ->orderBy('event_code')
                        ->pluck('event_code', 'event_code')
                        ->all())
                    ->multiple(),
                SelectFilter::make('subject_type')
                    ->label('Subject type')
                    ->options(fn () => SystemEvent::query()
                        ->distinct()
                        ->pluck('subject_type', 'subject_type')
                        ->mapWithKeys(fn ($v, $k) => [$k => class_basename($v)])
                        ->all()),
            ]);
    }
}
