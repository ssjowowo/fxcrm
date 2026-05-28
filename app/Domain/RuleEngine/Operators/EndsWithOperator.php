<?php

namespace App\Domain\RuleEngine\Operators;

class EndsWithOperator implements Operator
{
    public function code(): string
    {
        return 'ends_with';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null || $right === null) {
            return false;
        }

        return str_ends_with((string) $left, (string) $right);
    }

    public function acceptsTypes(): array
    {
        return ['string'];
    }
}
