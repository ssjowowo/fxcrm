<?php

namespace App\Domain\RuleEngine\Operators;

class IsFalseOperator implements Operator
{
    public function code(): string
    {
        return 'is_false';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return $left === false || $left === 0 || $left === '0' || $left === null;
    }

    public function acceptsTypes(): array
    {
        return ['boolean'];
    }
}
