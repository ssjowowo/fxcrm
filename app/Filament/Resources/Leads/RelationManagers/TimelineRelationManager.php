<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Models\Lead;
use App\Models\SystemEvent;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class TimelineRelationManager extends RelationManager
{
    protected static string $relationship = 'systemEvents';

    protected static ?string $title = 'Timeline';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-list-bullet';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        $subjectType = Lead::class;

        return $table
            ->query(function () use ($subjectType) {
                /** @var Lead $owner */
                $owner = $this->getOwnerRecord();

                return SystemEvent::query()
                    ->where('subject_type', $subjectType)
                    ->where('subject_id', $owner->getKey())
                    ->orderByDesc('occurred_at');
            })
            ->paginated(false)
            ->emptyStateHeading('No activity yet')
            ->emptyStateDescription('Add a note, schedule a reminder, or log a call from the tabs above.')
            ->columns([
                TextColumn::make('event_code')
                    ->badge()
                    ->color(fn (string $state) => match (true) {
                        str_starts_with($state, 'note.') => 'gray',
                        str_starts_with($state, 'reminder.') => 'info',
                        str_starts_with($state, 'task.') => 'warning',
                        str_starts_with($state, 'call.') => 'success',
                        str_starts_with($state, 'lead.') => 'gray',
                        str_starts_with($state, 'client.') => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->toggleable(),
                TextColumn::make('occurred_at')
                    ->label('When')
                    ->since()
                    ->tooltip(fn (SystemEvent $r) => $r->occurred_at?->toDateTimeString()),
                TextColumn::make('context_json')
                    ->label('Context')
                    ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state) : (string) $state)
                    ->limit(80)
                    ->tooltip(fn (SystemEvent $r) => json_encode($r->context_json, JSON_PRETTY_PRINT))
                    ->toggleable(),
            ]);
    }
}
