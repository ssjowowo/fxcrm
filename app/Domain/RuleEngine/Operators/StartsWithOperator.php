<?php

namespace App\Domain\RuleEngine\Operators;

class StartsWithOperator implements Operator
{
    public function code(): string
    {
        return 'starts_with';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null || $right === null) {
            return false;
        }

        return str_starts_with((string) $left, (string) $right);
    }

    public function acceptsTypes(): array
    {
        return ['string'];
    }
}
