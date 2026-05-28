<?php

namespace App\Domain\RuleEngine\Operators;

class OlderThanDaysOperator implements Operator
{
    public function code(): string
    {
        return 'older_than_days';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null) {
            return false;
        }
        $date = GreaterThanOperator::toCarbon($left);
        $days = (int) $right;

        return $date->lessThan(now()->subDays($days));
    }

    public function acceptsTypes(): array
    {
        return ['date'];
    }
}
