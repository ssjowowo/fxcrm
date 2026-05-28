<?php

namespace App\Domain\RuleEngine\Operators;

class LessThanOrEqualOperator implements Operator
{
    public function code(): string
    {
        return 'less_than_or_equal';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return (new LessThanOperator)->apply($left, $right)
            || (new EqualsOperator)->apply($left, $right);
    }

    public function acceptsTypes(): array
    {
        return ['number', 'date'];
    }
}
