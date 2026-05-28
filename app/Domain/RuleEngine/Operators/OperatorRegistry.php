<?php

namespace App\Domain\RuleEngine\Operators;

use RuntimeException;

class OperatorRegistry
{
    /** @var array<string, Operator> */
    private array $operators = [];

    public function register(Operator $operator): void
    {
        $this->operators[$operator->code()] = $operator;
    }

    public function get(string $code): Operator
    {
        return $this->operators[$code]
            ?? throw new RuntimeException("Unknown operator '{$code}'.");
    }

    public function has(string $code): bool
    {
        return isset($this->operators[$code]);
    }

    /** @return array<int, string> */
    public function codes(): array
    {
        return array_keys($this->operators);
    }

    /**
     * Return operator codes compatible with a given attribute value type.
     *
     * @return array<int, string>
     */
    public function compatibleWith(string $valueType): array
    {
        return array_keys(array_filter(
            $this->operators,
            fn (Operator $op) => in_array($valueType, $op->acceptsTypes(), true)
                || in_array('any', $op->acceptsTypes(), true),
        ));
    }
}
