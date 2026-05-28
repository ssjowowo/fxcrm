<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Models\Task;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-clipboard-document-list';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Hidden::make('created_by_user_id')->default(fn () => auth()->id()),
                Hidden::make('brand_id')->default(fn () => filament()->getTenant()?->getKey()),
                Hidden::make('status')->default('todo'),
                TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                Textarea::make('body')->rows(3)->columnSpanFull(),
                Select::make('priority')
                    ->options(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'])
                    ->default('normal')
                    ->required(),
                Select::make('assigned_to_user_id')
                    ->label('Assigned to')
                    ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => auth()->id())
                    ->searchable(),
                DateTimePicker::make('due_at'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_at', 'asc')
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('priority')->badge()->color(fn (string $state) => match ($state) {
                    'urgent' => 'danger',
                    'high' => 'warning',
                    'normal' => 'info',
                    'low' => 'gray',
                    default => 'gray',
                }),
                TextColumn::make('status')->badge(),
                TextColumn::make('assignedTo.name')->label('Assigned')->toggleable(),
                TextColumn::make('due_at')->dateTime()->sortable()
                    ->color(fn (Task $r) => $r->is_overdue ? 'danger' : null),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
