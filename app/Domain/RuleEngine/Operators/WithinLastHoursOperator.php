<?php

namespace App\Domain\RuleEngine\Operators;

class WithinLastHoursOperator implements Operator
{
    public function code(): string
    {
        return 'within_last_hours';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null) {
            return false;
        }
        $date = GreaterThanOperator::toCarbon($left);
        $hours = (int) $right;

        return $date->greaterThanOrEqualTo(now()->subHours($hours));
    }

    public function acceptsTypes(): array
    {
        return ['date'];
    }
}
