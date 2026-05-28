<?php

namespace App\Domain\RuleEngine\Operators;

class BetweenOperator implements Operator
{
    public function code(): string
    {
        return 'between';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if (! is_array($right) || count($right) < 2) {
            return false;
        }

        [$min, $max] = [$right[0], $right[1]];

        return (new GreaterThanOrEqualOperator)->apply($left, $min)
            && (new LessThanOrEqualOperator)->apply($left, $max);
    }

    public function acceptsTypes(): array
    {
        return ['number', 'date'];
    }
}
