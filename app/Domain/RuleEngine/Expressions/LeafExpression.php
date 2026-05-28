<?php

namespace App\Domain\RuleEngine\Expressions;

use App\Domain\RuleEngine\Operators\OperatorRegistry;
use App\Domain\RuleEngine\Subjects\RuleSubject;

class LeafExpression implements Expression
{
    public function __construct(
        public readonly string $attribute,
        public readonly string $operator,
        public readonly mixed $value = null,
    ) {
    }

    public function evaluate(RuleSubject $subject): bool
    {
        $left = $subject->attributeValue($this->attribute);
        $operator = app(OperatorRegistry::class)->get($this->operator);

        return $operator->apply($left, $this->value);
    }

    public function trace(RuleSubject $subject): array
    {
        $left = $subject->attributeValue($this->attribute);
        $result = (new self($this->attribute, $this->operator, $this->value))->evaluate($subject);

        return [[
            'attribute' => $this->attribute,
            'operator' => $this->operator,
            'expected' => $this->value,
            'actual' => $left,
            'result' => $result,
        ]];
    }
}
