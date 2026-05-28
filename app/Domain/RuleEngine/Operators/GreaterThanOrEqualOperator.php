<?php

namespace App\Domain\RuleEngine\Operators;

class GreaterThanOrEqualOperator implements Operator
{
    public function code(): string
    {
        return 'greater_than_or_equal';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return (new GreaterThanOperator)->apply($left, $right)
            || (new EqualsOperator)->apply($left, $right);
    }

    public function acceptsTypes(): array
    {
        return ['number', 'date'];
    }
}
