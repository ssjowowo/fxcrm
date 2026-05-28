<?php

namespace App\Actions\Documents;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\Client;
use App\Models\Document;
use App\Models\User;
use App\Services\Verification\VerificationLevelEvaluator;
use App\States\Document\Approved;
use App\States\Document\Rejected;
use App\States\Document\UnderReview;

class ReviewDocumentAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordEvent,
        private readonly VerificationLevelEvaluator $verificationEvaluator,
    ) {
    }

    /**
     * @param  'approved'|'rejected'  $decision
     */
    public function execute(Document $document, User $reviewer, string $decision, ?string $reason = null): Document
    {
        if ($document->status->equals(\App\States\Document\Uploaded::class)) {
            $document->status->transitionTo(UnderReview::class);
        }

        $document->status->transitionTo($decision === 'approved' ? Approved::class : Rejected::class);

        $document->forceFill([
            'reviewed_by_user_id' => $reviewer->getKey(),
            'reviewed_at' => now(),
            'rejection_reason' => $decision === 'rejected' ? $reason : null,
        ])->save();

        $this->recordEvent->record(
            eventCode: "document.{$decision}",
            subject: $document->subject,
            actor: $reviewer,
            context: ['document_id' => $document->getKey(), 'purpose' => $document->purpose],
        );

        if ($decision === 'approved' && $document->subject instanceof Client) {
            $this->verificationEvaluator->evaluate($document->subject);
        }

        return $document->refresh();
    }
}
