<?php

namespace App\States\KycSubmission;

class Approved extends KycState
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
