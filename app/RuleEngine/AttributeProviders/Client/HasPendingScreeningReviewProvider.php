<?php

namespace App\RuleEngine\AttributeProviders\Client;

use App\Models\Client;
use App\Models\ScreeningRecord;
use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class HasPendingScreeningReviewProvider implements AttributeProvider
{
    public function key(): string
    {
        return 'client.has_pending_screening_review';
    }

    public function describe(): string
    {
        return 'Whether the client has an open (unreviewed) screening match.';
    }

    public function resolve(mixed $subject): mixed
    {
        if (! $subject instanceof Client) {
            return false;
        }

        return ScreeningRecord::query()
            ->where('subject_type', Client::class)
            ->where('subject_id', $subject->getKey())
            ->whereHas('matches', fn ($q) => $q->where('status', 'open'))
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
