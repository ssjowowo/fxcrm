<?php

namespace App\RuleEngine\AttributeProviders\Lead;

use App\Models\Lead;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class IsUsTaxResidentProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'lead.is_us_tax_resident';
    }

    public function describe(): string
    {
        return 'Whether the lead has declared US tax residence (FATCA/CRS).';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Lead ? (bool) $subject->is_us_tax_resident : false;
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
        return 'field';
    }

}
