<?php

namespace App\Listeners\Schedule;

use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\DB;

class WriteTaskRun
{
    public function handle(object $event): void
    {
        try {
            match (true) {
                $event instanceof ScheduledTaskStarting => $this->starting($event),
                $event instanceof ScheduledTaskFinished => $this->finished($event, success: true),
                $event instanceof ScheduledTaskFailed => $this->finished($event, success: false),
                default => null,
            };
        } catch (\Throwable) {
            // never break the scheduler because of an audit failure
        }
    }

    private function starting(ScheduledTaskStarting $event): void
    {
        DB::table('scheduled_task_runs')->insert([
            'task_name' => $this->taskName($event),
            'started_at' => now(),
            'status' => 'running',
            'expected_next_run_at' => method_exists($event->task, 'nextRunDate') ? $event->task->nextRunDate() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function finished(object $event, bool $success): void
    {
        DB::table('scheduled_task_runs')
            ->where('task_name', $this->taskName($event))
            ->where('status', 'running')
            ->latest('started_at')
            ->limit(1)
            ->update([
                'finished_at' => now(),
                'status' => $success ? 'success' : 'failed',
                'exit_code' => $success ? 0 : 1,
                'output' => property_exists($event, 'task') && method_exists($event->task, 'output') ? (string) $event->task->output : null,
                'updated_at' => now(),
            ]);
    }

    private function taskName(object $event): string
    {
        if (property_exists($event, 'task') && property_exists($event->task, 'command')) {
            return (string) $event->task->command;
        }

        return $event->task->description ?? 'unknown';
    }
}
