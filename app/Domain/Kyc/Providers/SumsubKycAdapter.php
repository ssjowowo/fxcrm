<?php

namespace App\Domain\Kyc\Providers;

use App\Domain\Kyc\Contracts\BundlesScreeningResults;
use App\Domain\Kyc\Contracts\KycProvider;
use App\Domain\Kyc\Contracts\SupportsAmlScreening;
use App\Domain\Kyc\DTO\AmlResult;
use App\Domain\Kyc\DTO\KycSubmissionResult;
use App\Domain\Kyc\DTO\ScreeningExtractionPayload;
use App\Domain\Kyc\DTO\ScreeningMatchPayload;
use App\Domain\Kyc\DTO\WebhookResult;
use App\Models\Client;
use App\Models\KycConfiguration;
use Illuminate\Http\Request;

/**
 * Reference Sumsub adapter (sandbox). Implements the hosted-flow + webhook +
 * bundled sanctions/PEP/adverse-media screening extraction contracts.
 */
class SumsubKycAdapter implements BundlesScreeningResults, KycProvider, SupportsAmlScreening
{
    public function __construct(
        private readonly ?KycConfiguration $configuration = null,
    ) {
    }

    public function getHostedFlowUrl(Client $client, array $context = []): string
    {
        $appToken = $this->configuration?->credentials_encrypted_json['app_token'] ?? 'sbx:demo';
        $level = $context['level_name'] ?? 'basic-kyc-level';

        // Sandbox WebSDK link (stubbed; real impl exchanges an access token).
        return sprintf(
            'https://in.sumsub.com/websdk/p/%s?externalUserId=client-%d&levelName=%s',
            urlencode($appToken),
            $client->getKey(),
            urlencode($level),
        );
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = $this->configuration?->credentials_encrypted_json['secret_key'] ?? null;
        $digest = $request->header('X-Payload-Digest');

        if (! $secret || ! $digest) {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $digest);
    }

    public function handleWebhook(Request $request): WebhookResult
    {
        $payload = $request->json()->all();
        $reviewAnswer = data_get($payload, 'reviewResult.reviewAnswer'); // GREEN | RED

        return new WebhookResult(
            externalRequestId: (string) data_get($payload, 'applicantId', data_get($payload, 'externalUserId', '')),
            status: $reviewAnswer === 'GREEN' ? 'approved' : ($reviewAnswer === 'RED' ? 'rejected' : 'processing'),
            approved: $reviewAnswer === 'GREEN',
            documents: (array) data_get($payload, 'info.idDocs', []),
            raw: $payload,
            kycAddress: $this->extractAddress($payload),
        );
    }

    public function capabilities(): array
    {
        return ['screening' => true, 'bundled_results' => true, 'aml' => true];
    }

    public function runAmlScreening(Client $client): AmlResult
    {
        return new AmlResult([]);
    }

    // --- BundlesScreeningResults --------------------------------------------

    public function getSupportedBundledScreeningTypes(): array
    {
        return ['sanctions', 'pep', 'adverse_media'];
    }

    public function extractSanctionsResults(KycSubmissionResult $result): ?ScreeningExtractionPayload
    {
        return $this->extractByType($result, 'sanctions', 'SANCTION');
    }

    public function extractPepResults(KycSubmissionResult $result): ?ScreeningExtractionPayload
    {
        return $this->extractByType($result, 'pep', 'PEP');
    }

    public function extractAdverseMediaResults(KycSubmissionResult $result): ?ScreeningExtractionPayload
    {
        return $this->extractByType($result, 'adverse_media', 'ADVERSE_MEDIA');
    }

    private function extractByType(KycSubmissionResult $result, string $screeningType, string $sumsubTag): ?ScreeningExtractionPayload
    {
        // Sumsub nests AML hits under reviewResult.rejectLabels / info.checks.
        $hits = collect((array) data_get($result->raw, 'aml.hits', []))
            ->filter(fn ($hit) => strtoupper((string) data_get($hit, 'type', '')) === $sumsubTag);

        if ($hits->isEmpty()) {
            return null;
        }

        $matches = $hits->map(fn ($hit) => new ScreeningMatchPayload(
            matchType: 'name_match',
            listedEntityName: (string) data_get($hit, 'name', 'Unknown'),
            listedEntityAliases: (array) data_get($hit, 'aliases', []),
            listedEntitySource: (string) data_get($hit, 'source', $sumsubTag),
            matchConfidence: (float) data_get($hit, 'score', 0),
            matchDetails: (array) $hit,
        ))->values()->all();

        $highest = collect($matches)->max(fn (ScreeningMatchPayload $m) => $m->matchConfidence) ?? 0.0;

        return new ScreeningExtractionPayload(
            screeningType: $screeningType,
            dataSource: 'kyc_bundled',
            matchCount: count($matches),
            highestMatchConfidence: (float) $highest,
            matches: $matches,
            providerReference: $result->externalRequestId,
            rawResponse: (array) data_get($result->raw, 'aml', []),
        );
    }

    /** @return array<string, mixed>|null */
    private function extractAddress(array $payload): ?array
    {
        $addr = data_get($payload, 'info.addresses.0');

        return is_array($addr) ? $addr : null;
    }
}
