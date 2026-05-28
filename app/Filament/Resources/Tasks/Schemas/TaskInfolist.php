<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Models\Task;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TaskInfolist
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'todo' => 'To do',
        'in_progress' => 'In progress',
        'done' => 'Done',
        'cancelled' => 'Cancelled',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_COLORS = [
        'todo' => 'gray',
        'in_progress' => 'info',
        'done' => 'success',
        'cancelled' => 'danger',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Task')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('brand.name')->label('Brand'),
                        TextEntry::make('createdBy.name')->label('Created by')->placeholder('—'),
                        TextEntry::make('subject_type')->label('Attached to type'),
                        TextEntry::make('subject_id')->label('Attached to ID')->numeric(),
                        TextEntry::make('title')->columnSpanFull(),
                        TextEntry::make('body')->placeholder('—')->columnSpanFull(),
                    ]),

                Section::make('Assignment & priority')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('priority')->badge(),
                        TextEntry::make('assignedTo.name')->label('Assigned to')->placeholder('—'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => self::STATUS_LABELS[$state] ?? $state)
                            ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray'),
                    ]),

                Section::make('Scheduling')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('due_at')->dateTime()->placeholder('—'),
                    ]),

                Section::make('Completion')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('completed_at')->dateTime()->placeholder('—'),
                        TextEntry::make('completed_by_user_id')->label('Completed by')->numeric()->placeholder('—'),
                        TextEntry::make('kanban_position')->numeric()->placeholder('—'),
                    ]),

                Section::make('Record')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextEntry::make('created_at')->dateTime()->placeholder('—'),
                        TextEntry::make('updated_at')->dateTime()->placeholder('—'),
                        TextEntry::make('deleted_at')->dateTime()
                            ->visible(fn (Task $record): bool => $record->trashed()),
                    ]),
            ]);
    }
}
