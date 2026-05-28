<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Kyc\HandleKycEvent;
use App\Domain\Kyc\KycProviderRegistry;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\KycConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KycWebhookController extends Controller
{
    public function __invoke(Request $request, HandleKycEvent $handler): JsonResponse
    {
        /** @var KycConfiguration $config */
        $config = $request->attributes->get('kyc_configuration');

        $provider = app(KycProviderRegistry::class)->for($config);
        $result = $provider->handleWebhook($request);

        $client = $this->resolveClient($config, $result->externalRequestId);

        if (! $client) {
            // Acknowledge to avoid retries; nothing to attach to.
            return response()->json(['status' => 'ignored'], 200);
        }

        $handler->execute($client, $config, $provider, $result);

        return response()->json(['status' => 'ok']);
    }

    private function resolveClient(KycConfiguration $config, string $externalRequestId): ?Client
    {
        // externalUserId convention: "client-{id}".
        if (preg_match('/client-(\d+)/', $externalRequestId, $m)) {
            return Client::query()
                ->withoutGlobalScopes()
                ->where('brand_id', $config->brand_id)
                ->find((int) $m[1]);
        }

        // Fall back to an existing submission's client.
        return \App\Models\KycSubmission::query()
            ->where('external_request_id', $externalRequestId)
            ->first()?->client;
    }
}
