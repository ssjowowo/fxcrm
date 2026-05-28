<?php

namespace App\Actions\Activities;

use App\Models\Reminder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class CreateReminderAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordSystemEvent,
    ) {
    }

    public function execute(
        Model $subject,
        User $creator,
        string $body,
        CarbonInterface $dueAt,
        ?User $assignedTo = null,
    ): Reminder {
        $reminder = Reminder::create([
            'brand_id' => $subject->brand_id ?? $creator->brands->first()?->getKey(),
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'created_by_user_id' => $creator->getKey(),
            'assigned_to_user_id' => ($assignedTo ?? $creator)->getKey(),
            'body' => $body,
            'due_at' => $dueAt,
        ]);

        $this->recordSystemEvent->record(
            eventCode: 'reminder.created',
            subject: $subject,
            actor: $creator,
            context: ['reminder_id' => $reminder->getKey(), 'due_at' => $dueAt->toIso8601String()],
        );

        return $reminder;
    }
}
