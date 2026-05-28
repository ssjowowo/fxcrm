<?php

namespace App\States\KycSubmission;

class Rejected extends KycState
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
