<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class CountryCodeProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.country_code';
    }

    public function describe(): string
    {
        return 'ISO 3166-1 alpha-2 country code of the client.';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Client ? $subject->country_code : null;
    }

    public function valueType(): string
    {
        return 'string';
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
