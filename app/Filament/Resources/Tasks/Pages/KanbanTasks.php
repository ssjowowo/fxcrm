<?php

namespace App\Filament\Resources\Tasks\Pages;

use App\Filament\Resources\Tasks\TaskResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;

class KanbanTasks extends Page
{
    protected static string $resource = TaskResource::class;

    protected string $view = 'filament.resources.tasks.pages.kanban-tasks';

    protected static ?string $title = 'Tasks · Kanban';

    public function getHeading(): string
    {
        return 'Tasks';
    }

    public function getSubheading(): ?string
    {
        return 'Drag cards between columns to change status.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('listView')
                ->label('List view')
                ->icon(Heroicon::OutlinedListBullet)
                ->url(fn () => ListTasks::getUrl(tenant: filament()->getTenant())),
            CreateAction::make(),
        ];
    }
}
