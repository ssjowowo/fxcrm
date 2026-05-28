<?php

namespace App\Domain\RuleEngine\Expressions;

use App\Domain\RuleEngine\Subjects\RuleSubject;

interface Expression
{
    public function evaluate(RuleSubject $subject): bool;

    /** @return array<int, array<string, mixed>> Trace leaf-by-leaf for the explain endpoint. */
    public function trace(RuleSubject $subject): array;
}
