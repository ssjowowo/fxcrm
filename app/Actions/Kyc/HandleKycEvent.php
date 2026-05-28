<?php

namespace App\Actions\Kyc;

use App\Domain\Kyc\Contracts\BundlesScreeningResults;
use App\Domain\Kyc\Contracts\KycProvider;
use App\Domain\Kyc\DTO\KycSubmissionResult;
use App\Domain\Kyc\DTO\ScreeningExtractionPayload;
use App\Domain\Kyc\DTO\WebhookResult;
use App\Models\Client;
use App\Models\KycConfiguration;
use App\Models\KycSubmission;
use App\Models\ScreeningRecord;
use App\Services\Verification\VerificationLevelEvaluator;
use App\States\KycSubmission\Approved;
use App\States\KycSubmission\Processing;
use App\States\KycSubmission\Rejected;

class HandleKycEvent
{
    public function __construct(
        private readonly VerificationLevelEvaluator $verificationEvaluator,
        private readonly ApplyAddressMismatchPolicy $addressPolicy,
    ) {
    }

    /**
     * Persist a finalized KYC event: upsert the submission, extract bundled
     * screening, apply the address-mismatch policy, and (optionally) auto-apply
     * the verdict to the client's verification level.
     */
    public function execute(Client $client, KycConfiguration $config, KycProvider $provider, WebhookResult $result): KycSubmission
    {
        $submission = KycSubmission::firstOrNew([
            'external_request_id' => $result->externalRequestId,
        ]);

        $isNew = ! $submission->exists;
        $submission->fill([
            'brand_id' => $client->brand_id,
            'client_id' => $client->getKey(),
            'kyc_configuration_id' => $config->getKey(),
            'raw_result_encrypted_json' => $result->raw,
            'finalized_at' => now(),
        ]);
        if ($isNew) {
            $submission->status = match ($result->status) {
                'approved' => Approved::class,
                'rejected' => Rejected::class,
                default => Processing::class,
            };
        }
        $submission->save();

        // Bundled screening extraction → screening_records + screening_matches.
        if ($provider instanceof BundlesScreeningResults) {
            $this->extractScreening($client, $config, $provider, $result);
        }

        // Address mismatch policy.
        $this->addressPolicy->execute($client, $config, $result->kycAddress);

        // Auto-apply verdict (promote verification level) when enabled + approved.
        if ($config->auto_apply_verdicts && $result->approved) {
            $this->verificationEvaluator->evaluate($client);
        }

        return $submission->refresh();
    }

    private function extractScreening(Client $client, KycConfiguration $config, BundlesScreeningResults $provider, WebhookResult $result): void
    {
        $submissionResult = new KycSubmissionResult(
            externalRequestId: $result->externalRequestId,
            status: $result->status,
            approved: $result->approved,
            raw: $result->raw,
        );

        $payloads = array_filter([
            $provider->extractSanctionsResults($submissionResult),
            $provider->extractPepResults($submissionResult),
            $provider->extractAdverseMediaResults($submissionResult),
        ]);

        foreach ($payloads as $payload) {
            $this->persistScreening($client, $config, $payload);
        }
    }

    private function persistScreening(Client $client, KycConfiguration $config, ScreeningExtractionPayload $payload): void
    {
        $record = ScreeningRecord::create([
            'brand_id' => $client->brand_id,
            'subject_type' => Client::class,
            'subject_id' => $client->getKey(),
            'screening_type' => $payload->screeningType,
            'data_source' => $payload->dataSource,
            'provider_code' => $config->provider_code,
            'source_reference' => $payload->providerReference,
            'status' => 'pending_review',
            'result_summary_json' => ['match_count' => $payload->matchCount],
            'raw_result_encrypted_json' => $payload->rawResponse,
            'match_count' => $payload->matchCount,
            'highest_match_confidence' => $payload->highestMatchConfidence,
            'screened_at' => now(),
            'triggered_by' => 'kyc_submission',
        ]);

        foreach ($payload->matches as $match) {
            $record->matches()->create($match->toArray() + ['status' => 'open']);
        }
    }
}
