<?php

namespace App\Domain\Kyc\DTO;

class WebhookResult
{
    /**
     * @param  array<int, array<string, mixed>>  $documents
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $externalRequestId,
        public readonly string $status,
        public readonly bool $approved,
        public readonly array $documents = [],
        public readonly array $raw = [],
        public readonly ?array $kycAddress = null,
    ) {
    }
}
