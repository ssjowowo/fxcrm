<?php

namespace App\Domain\RuleEngine\Operators;

class LessThanOperator implements Operator
{
    public function code(): string
    {
        return 'less_than';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left < (float) $right;
        }
        if ($left instanceof \DateTimeInterface || $right instanceof \DateTimeInterface) {
            return GreaterThanOperator::toCarbon($left) < GreaterThanOperator::toCarbon($right);
        }

        return $left < $right;
    }

    public function acceptsTypes(): array
    {
        return ['number', 'date'];
    }
}
