<?php

namespace App\States\Document;

class Uploaded extends DocumentState
{
    public static string $name = 'uploaded';

    public function label(): string
    {
        return 'Uploaded';
    }

    public function color(): string
    {
        return 'info';
    }
}
