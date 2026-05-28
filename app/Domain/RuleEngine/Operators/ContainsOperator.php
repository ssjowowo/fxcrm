<?php

namespace App\Domain\RuleEngine\Operators;

class ContainsOperator implements Operator
{
    public function code(): string
    {
        return 'contains';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null || $right === null) {
            return false;
        }

        return str_contains((string) $left, (string) $right);
    }

    public function acceptsTypes(): array
    {
        return ['string'];
    }
}
