<?php

namespace App\Jobs\Health;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class DetectOverdueScheduledTasksJob implements ShouldQueue
{
    use Queueable;

    public const TOLERANCE_MINUTES = 5;

    public function handle(): void
    {
        DB::table('scheduled_task_runs')
            ->where('status', 'running')
            ->where('expected_next_run_at', '<', now()->subMinutes(self::TOLERANCE_MINUTES))
            ->update([
                'status' => 'overdue',
                'updated_at' => now(),
            ]);
    }
}
