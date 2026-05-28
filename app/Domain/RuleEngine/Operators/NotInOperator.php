<?php

namespace App\Domain\RuleEngine\Operators;

class NotInOperator implements Operator
{
    public function code(): string
    {
        return 'not_in';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        return ! (new InOperator)->apply($left, $right);
    }

    public function acceptsTypes(): array
    {
        return ['string', 'number'];
    }
}
