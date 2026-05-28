<?php

namespace App\Domain\Kyc\DTO;

class AmlResult
{
    /**
     * @param  array<int, ScreeningExtractionPayload>  $payloads
     */
    public function __construct(
        public readonly array $payloads = [],
    ) {
    }
}
