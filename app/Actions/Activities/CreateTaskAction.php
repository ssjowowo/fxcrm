<?php

namespace App\Actions\Activities;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CreateTaskAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordSystemEvent,
    ) {
    }

    public function execute(
        Model $subject,
        User $creator,
        string $title,
        ?string $body = null,
        string $priority = 'normal',
        ?User $assignedTo = null,
        ?\Carbon\CarbonInterface $dueAt = null,
    ): Task {
        $task = Task::create([
            'brand_id' => $subject->brand_id ?? $creator->brands->first()?->getKey(),
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'created_by_user_id' => $creator->getKey(),
            'assigned_to_user_id' => ($assignedTo ?? $creator)->getKey(),
            'title' => $title,
            'body' => $body,
            'priority' => $priority,
            'status' => 'todo',
            'due_at' => $dueAt,
        ]);

        $this->recordSystemEvent->record(
            eventCode: 'task.created',
            subject: $subject,
            actor: $creator,
            context: ['task_id' => $task->getKey(), 'priority' => $priority],
        );

        return $task;
    }
}
