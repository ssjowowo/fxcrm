<?php

namespace App\States\KycSubmission;

class Pending extends KycState
{
    public static string $name = 'pending';

    public function label(): string
    {
        return 'Pending';
    }

    public function color(): string
    {
        return 'gray';
    }
}
