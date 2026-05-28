<?php

namespace App\States\FormSubmission;

class Submitted extends SubmissionState
{
    public static string $name = 'submitted';

    public function label(): string
    {
        return 'Submitted';
    }

    public function color(): string
    {
        return 'info';
    }
}
