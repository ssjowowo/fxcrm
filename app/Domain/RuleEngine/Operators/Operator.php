<?php

namespace App\Domain\RuleEngine\Operators;

interface Operator
{
    public function code(): string;

    public function apply(mixed $left, mixed $right): bool;

    /** @return array<int, string> Value types this operator can compare. */
    public function acceptsTypes(): array;
}
