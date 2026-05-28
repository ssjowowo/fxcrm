<?php

namespace App\Jobs\Health;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class RecomputeQueueHealthJob implements ShouldQueue
{
    use Queueable;

    public const QUEUES = [
        'default',
        'notifications',
        'analytics',
        'trading',
        'commissions',
        'marketing',
        'heavy',
        'webhooks',
    ];

    public function handle(): void
    {
        foreach (self::QUEUES as $queue) {
            $depth = $this->queueDepth($queue);

            DB::table('queue_health_snapshots')->insert([
                'queue_name' => $queue,
                'depth' => $depth,
                'oldest_job_age_seconds' => 0,
                'recorded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('queue_health_snapshots')
            ->where('recorded_at', '<', now()->subDays(7))
            ->delete();
    }

    private function queueDepth(string $queue): int
    {
        try {
            return (int) Queue::size($queue);
        } catch (\Throwable) {
            return 0;
        }
    }
}
