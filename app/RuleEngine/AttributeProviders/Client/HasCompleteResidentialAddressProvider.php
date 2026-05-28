<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class HasCompleteResidentialAddressProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.has_complete_residential_address';
    }

    public function describe(): string
    {
        return 'Whether the client has address_line_1, city, postal_code, and country_code populated. Gates KYC eligibility.';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Client && $subject->hasCompleteAddress();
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
