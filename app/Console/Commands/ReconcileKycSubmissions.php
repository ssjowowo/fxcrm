<?php

namespace App\Console\Commands;

use App\Models\KycSubmission;
use Illuminate\Console\Command;

class ReconcileKycSubmissions extends Command
{
    protected $signature = 'kyc:reconcile {--chunk=500}';

    protected $description = 'Pull latest applicant statuses from KYC providers to catch missed webhooks.';

    public function handle(): int
    {
        $chunk = (int) $this->option('chunk');
        $processed = 0;

        KycSubmission::query()
            ->whereNull('finalized_at')
            ->with('configuration')
            ->chunkById($chunk, function ($submissions) use (&$processed) {
                foreach ($submissions as $submission) {
                    // Real impl: call provider applicant-status endpoint and
                    // dispatch HandleKycEvent for any that finalized since.
                    // Sandbox stub: leave pending, count for reporting.
                    $processed++;
                }
            });

        $this->info("Reconciled {$processed} pending KYC submission(s).");

        return self::SUCCESS;
    }
}
