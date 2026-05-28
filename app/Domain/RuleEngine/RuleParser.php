<?php

namespace App\Domain\RuleEngine;

use App\Domain\RuleEngine\Expressions\AndExpression;
use App\Domain\RuleEngine\Expressions\Expression;
use App\Domain\RuleEngine\Expressions\LeafExpression;
use App\Domain\RuleEngine\Expressions\NotExpression;
use App\Domain\RuleEngine\Expressions\OrExpression;
use InvalidArgumentException;

class RuleParser
{
    public function __construct(
        private readonly int $maxDepth = 8,
    ) {
    }

    public function parse(array $rule, int $depth = 0): Expression
    {
        if ($depth > $this->maxDepth) {
            throw new InvalidArgumentException("Rule expression nesting exceeds max depth ({$this->maxDepth}).");
        }

        if (isset($rule['and'])) {
            return new AndExpression(
                array_map(fn ($child) => $this->parse($child, $depth + 1), $rule['and']),
            );
        }

        if (isset($rule['or'])) {
            return new OrExpression(
                array_map(fn ($child) => $this->parse($child, $depth + 1), $rule['or']),
            );
        }

        if (isset($rule['not'])) {
            return new NotExpression($this->parse($rule['not'], $depth + 1));
        }

        if (! isset($rule['attribute'], $rule['operator'])) {
            throw new InvalidArgumentException('Leaf expression requires "attribute" and "operator" keys.');
        }

        return new LeafExpression(
            attribute: (string) $rule['attribute'],
            operator: (string) $rule['operator'],
            value: $rule['value'] ?? null,
        );
    }
}
