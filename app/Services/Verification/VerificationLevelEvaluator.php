<?php

namespace App\Services\Verification;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\Client;
use App\Models\ClientVerificationLevel;
use App\Models\Document;
use App\Models\VerificationLevel;

class VerificationLevelEvaluator
{
    public function __construct(
        private readonly RecordSystemEventAction $recordEvent,
    ) {
    }

    /**
     * Resolve the highest verification level the client currently satisfies and
     * persist it (auto-promotion). Returns the resolved level (or null when none
     * is defined for the brand).
     */
    public function evaluate(Client $client): ?VerificationLevel
    {
        $levels = VerificationLevel::query()
            ->where('brand_id', $client->brand_id)
            ->orderByDesc('priority')
            ->get();

        $satisfied = $levels->first(fn (VerificationLevel $level) => $this->satisfies($client, $level));

        if (! $satisfied) {
            // Fall back to the lowest-priority level if defined (e.g. unverified).
            $satisfied = $levels->sortBy('priority')->first();
        }

        if (! $satisfied) {
            return null;
        }

        $this->persist($client, $satisfied);

        return $satisfied;
    }

    private function satisfies(Client $client, VerificationLevel $level): bool
    {
        foreach ($level->required_documents_json ?? [] as $req) {
            $typeCode = $req['document_type_code'] ?? null;
            $purpose = $req['purpose'] ?? null;
            if (! $this->hasApprovedDocument($client, $typeCode, $purpose)) {
                return false;
            }
        }

        foreach ($level->required_form_codes_json ?? [] as $formCode) {
            if ($client->formStatus($formCode) !== 'approved') {
                return false;
            }
        }

        return true;
    }

    private function hasApprovedDocument(Client $client, ?string $typeCode, ?string $purpose): bool
    {
        return Document::query()
            ->where('subject_type', Client::class)
            ->where('subject_id', $client->getKey())
            ->where('status', 'approved')
            ->when($purpose, fn ($q) => $q->where('purpose', $purpose))
            ->when($typeCode, fn ($q) => $q->whereHas('documentType', fn ($d) => $d->where('code', $typeCode)))
            ->exists();
    }

    private function persist(Client $client, VerificationLevel $level): void
    {
        $record = ClientVerificationLevel::firstOrNew(['client_id' => $client->getKey()]);
        $previous = $record->current_verification_level_id;

        if ($previous === $level->getKey()) {
            return;
        }

        $history = $record->levels_history_json ?? [];
        $history[] = ['level_code' => $level->code, 'promoted_at' => now()->toDateTimeString()];

        $record->fill([
            'brand_id' => $client->brand_id,
            'current_verification_level_id' => $level->getKey(),
            'levels_history_json' => $history,
            'auto_promoted_at' => now(),
        ])->save();

        $this->recordEvent->record(
            eventCode: 'client.verification_level_changed',
            subject: $client,
            context: ['level_code' => $level->code],
        );
    }
}
