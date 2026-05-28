<?php

namespace App\Actions\Forms;

use App\Actions\Activities\RecordSystemEventAction;
use App\Models\FormSubmission;
use App\Models\User;
use App\States\FormSubmission\Approved;
use App\States\FormSubmission\NeedsRevision;
use App\States\FormSubmission\Rejected;
use App\States\FormSubmission\UnderReview;

class ReviewSubmissionAction
{
    public function __construct(
        private readonly RecordSystemEventAction $recordEvent,
        private readonly ApplyApprovedFormMappings $applyMappings,
    ) {
    }

    /**
     * Apply a review decision to a submission.
     *
     * @param  'approved'|'rejected'|'needs_revision'  $decision
     */
    public function execute(FormSubmission $submission, User $reviewer, string $decision, ?string $notes = null): FormSubmission
    {
        if (! $submission->status->equals(UnderReview::class)) {
            $submission->status->transitionTo(UnderReview::class);
        }

        $target = match ($decision) {
            'approved' => Approved::class,
            'rejected' => Rejected::class,
            'needs_revision' => NeedsRevision::class,
        };

        $submission->status->transitionTo($target);

        $submission->forceFill([
            'decision' => $decision,
            'review_notes' => $notes,
            'reviewed_by_user_id' => $reviewer->getKey(),
            'reviewed_at' => now(),
        ])->save();

        $this->recordEvent->record(
            eventCode: "form.submission_{$decision}",
            subject: $submission->subject,
            actor: $reviewer,
            context: ['form_submission_id' => $submission->getKey(), 'form_id' => $submission->form_id],
        );

        if ($decision === 'approved') {
            $this->applyMappings->apply($submission);
        }

        return $submission->refresh();
    }
}
