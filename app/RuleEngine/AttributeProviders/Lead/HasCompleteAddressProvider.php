<?php

namespace App\RuleEngine\AttributeProviders\Lead;

use App\Models\Lead;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class HasCompleteAddressProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'lead.has_complete_address';
    }

    public function describe(): string
    {
        return 'Whether the lead has address_line_1, city, postal_code, and country_code populated.';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Lead && $subject->hasCompleteAddress();
    }

    public function valueType(): string
    {
        return 'boolean';
    }

    public function subjectTypes(): array
    {
        return [Lead::class];
    }
    public function category(): string
    {
        return 'derived';
    }

}
