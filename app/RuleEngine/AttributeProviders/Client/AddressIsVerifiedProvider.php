<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class AddressIsVerifiedProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.address_is_verified';
    }

    public function describe(): string
    {
        return 'True when address_verification_status is one of the verified_by_* values.';
    }

    public function resolve(mixed $subject): mixed
    {
        if (! $subject instanceof Client) {
            return false;
        }

        return in_array($subject->address_verification_status, [
            'verified_by_kyc_provider',
            'verified_by_proof_of_address_document',
            'verified_by_address_lookup_api',
        ], true);
    }

    public function valueType(): string
    {
        return 'boolean';
    }

    public function subjectTypes(): array
    {
        return [Client::class];
    }
    public function category(): string
    {
        return 'derived';
    }

}
