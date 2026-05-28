<?php

namespace App\RuleEngine\AttributeProviders\Lead;

use App\Models\Lead;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class TeamProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'lead.team';
    }

    public function describe(): string
    {
        return 'The name of the team the lead is assigned to.';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Lead ? $subject->team?->name : null;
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
