<?php

namespace App\Domain\Kyc\DTO;

class ScreeningMatchPayload
{
    /**
     * @param  array<int, string>  $listedEntityAliases
     * @param  array<string, mixed>  $matchDetails
     */
    public function __construct(
        public readonly string $matchType,
        public readonly string $listedEntityName,
        public readonly array $listedEntityAliases = [],
        public readonly ?string $listedEntitySource = null,
        public readonly float $matchConfidence = 0.0,
        public readonly array $matchDetails = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'match_type' => $this->matchType,
            'listed_entity_name' => $this->listedEntityName,
            'listed_entity_aliases_json' => $this->listedEntityAliases,
            'listed_entity_source' => $this->listedEntitySource,
            'match_confidence' => $this->matchConfidence,
            'match_details_json' => $this->matchDetails,
        ];
    }
}
