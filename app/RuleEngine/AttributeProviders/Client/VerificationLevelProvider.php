<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class VerificationLevelProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.verification_level';
    }

    public function describe(): string
    {
        return 'The client\'s current verification level code (e.g. unverified / basic / full).';
    }

    public function resolve(mixed $subject): mixed
    {
        return $subject instanceof Client ? $subject->verificationLevelCode() : null;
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
