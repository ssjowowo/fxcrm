<?php

namespace App\Domain\RuleEngine\Operators;

class WithinLastDaysOperator implements Operator
{
    public function code(): string
    {
        return 'within_last_days';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null) {
            return false;
        }
        $date = GreaterThanOperator::toCarbon($left);
        $days = (int) $right;

        return $date->greaterThanOrEqualTo(now()->subDays($days));
    }

    public function acceptsTypes(): array
    {
        return ['date'];
    }
}
