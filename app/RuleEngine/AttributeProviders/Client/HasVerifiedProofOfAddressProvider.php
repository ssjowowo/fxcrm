<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\Models\Document;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class HasVerifiedProofOfAddressProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.has_verified_proof_of_address';
    }

    public function describe(): string
    {
        return 'Whether the client has an approved proof-of-address document.';
    }

    public function resolve(mixed $subject): mixed
    {
        if (! $subject instanceof Client) {
            return false;
        }

        return Document::query()
            ->where('subject_type', Client::class)
            ->where('subject_id', $subject->getKey())
            ->where('purpose', 'proof_of_address')
            ->where('status', 'approved')
            ->exists();
    }

    public function valueType(): string
    {
        return 'boolean';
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
