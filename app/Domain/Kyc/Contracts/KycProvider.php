<?php

namespace App\Domain\Kyc\Contracts;

use App\Domain\Kyc\DTO\WebhookResult;
use App\Models\Client;
use Illuminate\Http\Request;

interface KycProvider
{
    /**
     * Hosted verification flow URL (iframe / redirect) for the portal.
     *
     * @param  array<string, mixed>  $context
     */
    public function getHostedFlowUrl(Client $client, array $context = []): string;

    /**
     * Parse + verify an inbound provider webhook into a normalized result.
     */
    public function handleWebhook(Request $request): WebhookResult;

    /**
     * Capability flags, e.g. ['screening' => true, 'bundled_results' => true].
     *
     * @return array<string, bool>
     */
    public function capabilities(): array;

    /**
     * Verify the signature of an inbound webhook request.
     */
    public function verifyWebhookSignature(Request $request): bool;
}
