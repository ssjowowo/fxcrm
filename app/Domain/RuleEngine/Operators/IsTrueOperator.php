<?php

namespace App\Domain\RuleEngine\Operators;

class IsTrueOperator implements Operator
{
    public function code(): string
    {
        return 'is_true';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return $left === true || $left === 1 || $left === '1';
    }

    public function acceptsTypes(): array
    {
        return ['boolean'];
    }
}
