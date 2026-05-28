<?php

namespace App\Domain\RuleEngine\Operators;

class NotEqualsOperator implements Operator
{
    public function code(): string
    {
        return 'not_equals';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return ! (new EqualsOperator)->apply($left, $right);
    }

    public function acceptsTypes(): array
    {
        return ['string', 'number', 'boolean', 'date', 'array'];
    }
}
