<?php

namespace App\States\FormSubmission;

class Rejected extends SubmissionState
{
    public static string $name = 'rejected';

    public function label(): string
    {
        return 'Rejected';
    }

    public function color(): string
    {
        return 'danger';
    }
}
