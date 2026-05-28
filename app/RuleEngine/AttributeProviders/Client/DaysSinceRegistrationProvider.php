<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class DaysSinceRegistrationProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.days_since_registration';
    }

    public function describe(): string
    {
        return 'Whole days elapsed since the client record was created.';
    }

    public function resolve(mixed $subject): mixed
    {
        if (! $subject instanceof Client || ! $subject->created_at) {
            return null;
        }

        return (int) $subject->created_at->diffInDays(now());
    }

    public function valueType(): string
    {
        return 'number';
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
