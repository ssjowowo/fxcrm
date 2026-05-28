<?php

namespace App\Domain\RuleEngine\Operators;

class EqualsOperator implements Operator
{
    public function code(): string
    {
        return 'equals';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left === (float) $right;
        }

        return $left == $right;
    }

    public function acceptsTypes(): array
    {
        return ['string', 'number', 'boolean', 'date', 'array'];
    }
}
