<?php

namespace App\Domain\RuleEngine\Expressions;

use App\Domain\RuleEngine\Subjects\RuleSubject;

class NotExpression implements Expression
{
    public function __construct(public readonly Expression $child)
    {
    }

    public function evaluate(RuleSubject $subject): bool
    {
        return ! $this->child->evaluate($subject);
    }

    public function trace(RuleSubject $subject): array
    {
        $traces = $this->child->trace($subject);
        foreach ($traces as &$entry) {
            $entry['negated'] = true;
            if (isset($entry['result'])) {
                $entry['result'] = ! $entry['result'];
            }
        }

        return $traces;
    }
}
