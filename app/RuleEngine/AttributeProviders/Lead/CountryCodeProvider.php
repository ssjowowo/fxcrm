<?php

namespace App\RuleEngine\AttributeProviders\Lead;

use App\Models\Lead;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class CountryCodeProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'lead.country_code';
    }

    public function describe(): string
    {
        return 'ISO 3166-1 alpha-2 country code of the lead.';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Lead ? $subject->country_code : null;
    }

    public function valueType(): string
    {
        return 'string';
    }

    public function subjectTypes(): array
    {
        return [Lead::class];
    }
    public function category(): string
    {
        return 'field';
    }

}
