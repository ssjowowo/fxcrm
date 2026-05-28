<?php

namespace App\States\FormSubmission;

class Draft extends SubmissionState
{
    public static string $name = 'draft';

    public function label(): string
    {
        return 'Draft';
    }

    public function color(): string
    {
        return 'gray';
    }
}
