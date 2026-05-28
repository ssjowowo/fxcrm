<?php

use App\Models\Task;
use Filament\Facades\Filament;
use Illuminate\Support\Collection;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public const COLUMNS = [
        'todo' => 'To Do',
        'in_progress' => 'In Progress',
        'done' => 'Done',
        'cancelled' => 'Cancelled',
    ];

    public const PRIORITY_COLORS = [
        'low' => '#9ca3af',
        'normal' => '#3b82f6',
        'high' => '#f59e0b',
        'urgent' => '#ef4444',
    ];

    public ?string $error = null;

    #[On('kanban:move')]
    public function moveCard(int $taskId, string $newStatus, ?string $previousStatus, int $newPosition): void
    {
        $this->error = null;

        $task = Task::query()->find($taskId);

        if (! $task) {
            return;
        }

        $tenant = Filament::getTenant();
        if ($tenant && $task->brand_id !== $tenant->getKey()) {
            return;
        }

        $user = auth()->user();
        if ($user && method_exists($user, 'can') && ! $user->can('update', $task)) {
            return;
        }

        try {
            if ($task->status !== $newStatus) {
                $task->transitionTo($newStatus);
            }
        } catch (\DomainException $e) {
            $this->error = $e->getMessage();

            return;
        }

        $task->update(['kanban_position' => $newPosition]);

        $this->reindexColumn($newStatus);

        if ($previousStatus && $previousStatus !== $newStatus) {
            $this->reindexColumn($previousStatus);
        }
    }

    public function dismissError(): void
    {
        $this->error = null;
    }

    /**
     * @return array<string, Collection<int, Task>>
     */
    public function getTasksProperty(): array
    {
        $tenant = Filament::getTenant();

        $tasks = Task::query()
            ->when($tenant, fn ($q) => $q->where('brand_id', $tenant->getKey()))
            ->with(['assignedTo:id,name'])
            ->orderBy('kanban_position')
            ->orderByDesc('created_at')
            ->get();

        $grouped = $tasks->groupBy('status');

        $result = [];
        foreach (array_keys(self::COLUMNS) as $status) {
            $result[$status] = $grouped->get($status, collect());
        }

        return $result;
    }

    public function with(): array
    {
        return [
            'tasks' => $this->getTasksProperty(),
            'columns' => self::COLUMNS,
            'priorityColors' => self::PRIORITY_COLORS,
        ];
    }

    private function reindexColumn(string $status): void
    {
        $tenant = Filament::getTenant();

        $tasks = Task::query()
            ->when($tenant, fn ($q) => $q->where('brand_id', $tenant->getKey()))
            ->where('status', $status)
            ->orderBy('kanban_position')
            ->orderByDesc('created_at')
            ->get();

        foreach ($tasks->values() as $index => $task) {
            if ($task->kanban_position !== $index) {
                $task->update(['kanban_position' => $index]);
            }
        }
    }
};
?>

<div id="fxcrm-tasks-kanban" x-data x-init="window.fxcrmInitKanban('fxcrm-tasks-kanban')">
    @if ($error)
        <div style="margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.4); color: rgb(220 38 38); display: flex; justify-content: space-between; align-items: center;">
            <span>{{ $error }}</span>
            <button type="button" wire:click="dismissError" style="background: transparent; border: 0; cursor: pointer; color: inherit; font-weight: 600;">×</button>
        </div>
    @endif

    <div style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem;">
        @foreach ($columns as $status => $label)
            <section style="background: rgba(107,114,128,0.06); border: 1px solid rgba(107,114,128,0.2); border-radius: 0.5rem; padding: 0.75rem; min-height: 60vh;">
                <header style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <h3 style="font-size: 0.875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
                        {{ $label }}
                    </h3>
                    <span style="font-size: 0.75rem; padding: 0.125rem 0.5rem; background: rgba(107,114,128,0.2); border-radius: 9999px;">
                        {{ $tasks[$status]->count() }}
                    </span>
                </header>

                <div data-kanban-column="{{ $status }}"
                     style="display: flex; flex-direction: column; gap: 0.5rem; min-height: 4rem;">
                    @foreach ($tasks[$status] as $task)
                        <article data-task-id="{{ $task->id }}"
                                 wire:key="task-{{ $task->id }}"
                                 style="background: white; border: 1px solid rgba(107,114,128,0.25); border-radius: 0.375rem; padding: 0.625rem 0.75rem; cursor: grab; box-shadow: 0 1px 2px rgba(0,0,0,0.04);"
                                 class="dark:!bg-gray-800 dark:!border-gray-700">
                            <div style="display: flex; justify-content: space-between; align-items: start; gap: 0.5rem; margin-bottom: 0.25rem;">
                                <strong style="font-size: 0.875rem;">{{ $task->title }}</strong>
                                <span style="font-size: 0.625rem; padding: 0.125rem 0.4rem; border-radius: 9999px; background: {{ $priorityColors[$task->priority] ?? '#9ca3af' }}; color: white; text-transform: uppercase; letter-spacing: 0.04em;">
                                    {{ $task->priority }}
                                </span>
                            </div>

                            @if ($task->subject_type && $task->subject_id)
                                <div style="font-size: 0.7rem; color: rgb(107 114 128); margin-bottom: 0.25rem;">
                                    {{ class_basename($task->subject_type) }} #{{ $task->subject_id }}
                                </div>
                            @endif

                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.7rem; color: rgb(107 114 128); margin-top: 0.375rem;">
                                <span>
                                    {{ $task->assignedTo?->name ?? 'Unassigned' }}
                                </span>
                                @if ($task->due_at)
                                    <span @class([
                                        'fxcrm-overdue' => $task->is_overdue,
                                    ]) style="{{ $task->is_overdue ? 'color: rgb(220 38 38); font-weight: 600;' : '' }}">
                                        {{ $task->due_at->diffForHumans() }}
                                    </span>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
