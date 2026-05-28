<?php

namespace App\RuleEngine\AttributeProviders;

use App\Models\Lead;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;
use App\Services\JurisdictionResolver;

class LeadJurisdictionAttributeProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'lead.jurisdiction.code';
    }

    public function describe(): string
    {
        return 'The jurisdiction code resolved from the lead\'s self-declared country.';
    }

    public function resolve(mixed $subject): mixed
    {
        if (! $subject instanceof Lead || ! $subject->country_code) {
            return null;
        }

        return app(JurisdictionResolver::class)
            ->resolve($subject->country_code, $subject->brand)
            ?->code;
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
        return 'derived';
    }

}
