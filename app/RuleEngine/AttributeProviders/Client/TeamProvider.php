<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class TeamProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.team';
    }

    public function describe(): string
    {
        return 'The name of the team the client is assigned to.';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Client ? $subject->team?->name : null;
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
