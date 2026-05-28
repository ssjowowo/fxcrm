<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class IsUsTaxResidentProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.is_us_tax_resident';
    }

    public function describe(): string
    {
        return 'Whether the client is a US tax resident (FATCA/CRS).';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Client ? (bool) $subject->is_us_tax_resident : false;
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
        return 'field';
    }

}
