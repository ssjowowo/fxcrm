<?php

namespace App\States\Document;

class Superseded extends DocumentState
{
    public static string $name = 'superseded';

    public function label(): string
    {
        return 'Superseded';
    }

    public function color(): string
    {
        return 'gray';
    }
}
