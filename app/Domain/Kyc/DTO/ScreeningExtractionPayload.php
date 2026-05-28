<?php

namespace App\Domain\Kyc\DTO;

class ScreeningExtractionPayload
{
    /**
     * @param  array<int, ScreeningMatchPayload>  $matches
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public readonly string $screeningType,
        public readonly string $dataSource = 'kyc_bundled',
        public readonly int $matchCount = 0,
        public readonly float $highestMatchConfidence = 0.0,
        public readonly array $matches = [],
        public readonly ?string $providerReference = null,
        public readonly array $rawResponse = [],
    ) {
    }
}
