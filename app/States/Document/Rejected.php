<?php

namespace App\States\Document;

class Rejected extends DocumentState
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
