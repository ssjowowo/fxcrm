<?php

namespace App\Domain\Addresses;

final class AddressValidationResult
{
    /**
     * @param  array<string, mixed>  $normalized
     * @param  array<int, string>  $warnings
     */
    public function __construct(
        public readonly bool $isValid,
        public readonly array $normalized,
        public readonly ?float $lat = null,
        public readonly ?float $lng = null,
        public readonly array $warnings = [],
    ) {
    }

    public function toArray(): array
    {
        return [
            'is_valid' => $this->isValid,
            'normalized' => $this->normalized,
            'lat' => $this->lat,
            'lng' => $this->lng,
            'warnings' => $this->warnings,
        ];
    }
}
