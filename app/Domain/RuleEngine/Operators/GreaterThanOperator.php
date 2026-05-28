<?php

namespace App\Domain\RuleEngine\Operators;

class GreaterThanOperator implements Operator
{
    public function code(): string
    {
        return 'greater_than';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (float) $left > (float) $right;
        }
        if ($left instanceof \DateTimeInterface || $right instanceof \DateTimeInterface) {
            return self::toCarbon($left) > self::toCarbon($right);
        }

        return $left > $right;
    }

    public function acceptsTypes(): array
    {
        return ['number', 'date'];
    }

    public static function toCarbon(mixed $v): \Carbon\Carbon
    {
        return \Carbon\Carbon::parse(is_string($v) ? $v : ($v instanceof \DateTimeInterface ? $v->format('c') : (string) $v));
    }
}
