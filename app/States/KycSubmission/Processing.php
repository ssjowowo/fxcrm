<?php

namespace App\States\KycSubmission;

class Processing extends KycState
{
    public static string $name = 'processing';

    public function label(): string
    {
        return 'Processing';
    }

    public function color(): string
    {
        return 'warning';
    }
}
