<?php

namespace App\Domain\Kyc\DTO;

class KycSubmissionResult
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $externalRequestId,
        public readonly string $status,
        public readonly bool $approved,
        public readonly array $raw = [],
    ) {
    }
}
