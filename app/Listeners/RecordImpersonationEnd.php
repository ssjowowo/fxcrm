<?php

namespace App\Listeners;

use App\Models\ImpersonationLog;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

class RecordImpersonationEnd
{
    public function handle(LeaveImpersonation $event): void
    {
        ImpersonationLog::query()
            ->where('impersonator_id', $event->impersonator->getAuthIdentifier())
            ->where('impersonated_id', $event->impersonated->getAuthIdentifier())
            ->whereNull('ended_at')
            ->latest('id')
            ->first()
            ?->update(['ended_at' => now()]);
    }
}
