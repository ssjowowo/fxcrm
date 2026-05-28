<?php

namespace App\Domain\RuleEngine\Operators;

class IsNullOperator implements Operator
{
    public function code(): string
    {
        return 'is_null';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return $left === null;
    }

    public function acceptsTypes(): array
    {
        return ['string', 'number', 'boolean', 'date', 'array'];
    }
}
