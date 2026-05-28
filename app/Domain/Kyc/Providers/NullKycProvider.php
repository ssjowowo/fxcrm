<?php

namespace App\Domain\Kyc\Providers;

use App\Domain\Kyc\Contracts\KycProvider;
use App\Domain\Kyc\DTO\WebhookResult;
use App\Models\Client;
use Illuminate\Http\Request;

/**
 * Placeholder provider so the portal + tests work before a real adapter is
 * configured. Returns a stub hosted URL and a no-op webhook result.
 */
class NullKycProvider implements KycProvider
{
    public function getHostedFlowUrl(Client $client, array $context = []): string
    {
        return url('/kyc-not-configured');
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        return new WebhookResult(
            externalRequestId: (string) $request->input('externalRequestId', ''),
            status: 'pending',
            approved: false,
        );
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        return true;
    }

    public function capabilities(): array
    {
        return ['screening' => false, 'bundled_results' => false];
    }
}
