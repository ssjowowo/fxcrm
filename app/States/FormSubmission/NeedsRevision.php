<?php

namespace App\States\FormSubmission;

class NeedsRevision extends SubmissionState
{
    public static string $name = 'needs_revision';

    public function label(): string
    {
        return 'Needs revision';
    }

    public function color(): string
    {
        return 'warning';
    }
}
