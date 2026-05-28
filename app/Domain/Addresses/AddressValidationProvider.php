<?php

namespace App\Domain\Addresses;

interface AddressValidationProvider
{
    public function code(): string;

    /**
     * @param  array<string, mixed>  $address
     */
    public function validate(array $address): AddressValidationResult;

    /**
     * @return array<int, array{label: string, value: array<string, mixed>}>
     */
    public function suggest(string $query, ?string $countryCode = null): array;
}
