<?php

namespace App\States\Document;

class UnderReview extends DocumentState
{
    public static string $name = 'under_review';

    public function label(): string
    {
        return 'Under review';
    }

    public function color(): string
    {
        return 'warning';
    }
}
