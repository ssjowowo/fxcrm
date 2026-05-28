<?php

namespace App\Domain\RuleEngine\Operators;

class InOperator implements Operator
{
    public function code(): string
    {
        return 'in';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if (! is_array($right)) {
            return false;
        }

        foreach ($right as $candidate) {
            if ((new EqualsOperator)->apply($left, $candidate)) {
                return true;
            }
        }

        return false;
    }

    public function acceptsTypes(): array
    {
        return ['string', 'number'];
    }
}
