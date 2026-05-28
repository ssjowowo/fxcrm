<?php

namespace App\Jobs\Health;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class RecomputeProviderHealthStatesJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        // Rolls up the last 10 snapshots per provider into a single current
        // status row. Concrete computation lands as each provider integration
        // arrives (KYC = M2.3, PSP = M3.2, trading = M3.5, notifications = M6.1).
        // M0 only declares the job to keep the schedule wired.

        DB::table('provider_health_snapshots')
            ->where('recorded_at', '<', now()->subDays(7))
            ->delete();
    }
}
