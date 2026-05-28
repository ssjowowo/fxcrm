<?php

namespace App\RuleEngine\AttributeProviders;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;
use App\Services\JurisdictionResolver;

class ClientJurisdictionAttributeProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.jurisdiction.code';
    }

    public function describe(): string
    {
        return 'The jurisdiction code resolved from the client\'s country of residence.';
    }

    public function resolve(mixed $subject): mixed
    {
        if (! $subject instanceof Client || ! $subject->country_code) {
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
        return [Client::class];
    }
    public function category(): string
    {
        return 'derived';
    }

}
