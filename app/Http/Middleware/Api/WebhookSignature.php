<?php

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class WebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        // M0 only stubs the verification middleware. Concrete signature checks
        // (HMAC-SHA256 against per-provider secrets) land in:
        //
        // - M2.3 (KYC provider webhooks)
        // - M3.2 (PSP webhooks)
        // - M3.5 (trading platform sync)
        // - M6.1 (notification delivery receipts)
        //
        // The middleware sits in the stack today so the route group can
        // already declare per-provider webhook routes without re-wiring.

        return $next($request);
    }
}
