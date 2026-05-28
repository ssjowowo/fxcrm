<?php

namespace App\Domain\RuleEngine\Operators;

class RegexMatchOperator implements Operator
{
    public function code(): string
    {
        return 'regex_match';
    }

    public function apply(mixed $left, mixed $right): bool
    {
        if ($left === null || $right === null) {
            return false;
        }

        $pattern = (string) $right;
        if ($pattern === '') {
            return false;
        }
        // Allow patterns without delimiters by wrapping in /.../
        if (! preg_match('/^[\/#~].+[\/#~][a-zA-Z]*$/', $pattern)) {
            $pattern = '/'.$pattern.'/';
        }

        return @preg_match($pattern, (string) $left) === 1;
    }

    public function acceptsTypes(): array
    {
        return ['string'];
    }
}
