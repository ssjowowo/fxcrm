<?php

namespace App\States\FormSubmission;

class Approved extends SubmissionState
{
    public static string $name = 'approved';

    public function label(): string
    {
        return 'Approved';
    }

    public function color(): string
    {
        return 'success';
    }
}
