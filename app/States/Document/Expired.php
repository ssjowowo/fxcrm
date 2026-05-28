<?php

namespace App\States\Document;

class Expired extends DocumentState
{
    public static string $name = 'expired';

    public function label(): string
    {
        return 'Expired';
    }

    public function color(): string
    {
        return 'gray';
    }
}
