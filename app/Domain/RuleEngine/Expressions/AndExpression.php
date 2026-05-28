<?php

namespace App\Domain\RuleEngine\Expressions;

use App\Domain\RuleEngine\Subjects\RuleSubject;

class AndExpression implements Expression
{
    /** @param array<int, Expression> $children */
    public function __construct(public readonly array $children)
    {
    }

    public function evaluate(RuleSubject $subject): bool
    {
        foreach ($this->children as $child) {
            if (! $child->evaluate($subject)) {
                return false;
            }
        }

        return true;
    }

    public function trace(RuleSubject $subject): array
    {
        $traces = [];
        foreach ($this->children as $child) {
            foreach ($child->trace($subject) as $entry) {
                $traces[] = $entry + ['group' => 'AND'];
            }
        }

        return $traces;
    }
}
