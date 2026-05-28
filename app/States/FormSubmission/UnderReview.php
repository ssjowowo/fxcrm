<?php

namespace App\States\FormSubmission;

class UnderReview extends SubmissionState
{
    public static string $name = 'under_review';

    public function label(): string
    {
        return 'Under review';
    }

    public function color(): string
    {
        return 'warning';
    }
}
