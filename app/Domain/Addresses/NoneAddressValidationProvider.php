<?php

namespace App\Domain\Addresses;

class NoneAddressValidationProvider implements AddressValidationProvider
{
    public function code(): string
    {
        return 'none';
    }

    public function validate(array $address): AddressValidationResult
    {
        return new AddressValidationResult(
            isValid: true,
            normalized: $address,
        );
    }

    public function suggest(string $query, ?string $countryCode = null): array
    {
        return [];
    }
}
