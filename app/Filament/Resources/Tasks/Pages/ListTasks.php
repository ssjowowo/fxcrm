<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\TaskResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('kanbanView')
                ->label('Kanban view')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->url(fn () => KanbanTasks::getUrl(tenant: filament()->getTenant())),
            CreateAction::make(),
        ];
    }
}
