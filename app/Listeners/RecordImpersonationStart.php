<?php

namespace App\Listeners;

use App\Models\ImpersonationLog;
use Filament\Facades\Filament;
use STS\FilamentImpersonate\Events\EnterImpersonation;

class RecordImpersonationStart
{
    public function handle(EnterImpersonation $event): void
    {
        ImpersonationLog::create([
            'impersonator_id' => $event->impersonator->getAuthIdentifier(),
            'impersonated_id' => $event->impersonated->getAuthIdentifier(),
            'brand_id' => Filament::getTenant()?->getKey(),
            'started_at' => now(),
            'ip_address' => request()?->ip(),
            'user_agent' => substr((string) (request()?->userAgent() ?? ''), 0, 500),
        ]);
    }
}
