<?php

namespace App\Domain\Kyc\Contracts;

use App\Domain\Kyc\DTO\KycSubmissionResult;
use App\Domain\Kyc\DTO\ScreeningExtractionPayload;

interface BundlesScreeningResults
{
    /** @return array<int, string> e.g. ['sanctions', 'pep', 'adverse_media'] */
    public function getSupportedBundledScreeningTypes(): array;

    public function extractSanctionsResults(KycSubmissionResult $result): ?ScreeningExtractionPayload;

    public function extractPepResults(KycSubmissionResult $result): ?ScreeningExtractionPayload;

    public function extractAdverseMediaResults(KycSubmissionResult $result): ?ScreeningExtractionPayload;
}
