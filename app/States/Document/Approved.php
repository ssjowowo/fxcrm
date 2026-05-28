<?php

namespace App\States\Document;

class Approved extends DocumentState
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
