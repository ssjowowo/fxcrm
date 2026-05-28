<?php

namespace App\Domain\RuleEngine;

use App\Domain\RuleEngine\Subjects\RuleSubject;

class RuleEvaluator
{
    public function __construct(
        private readonly RuleParser $parser,
    ) {
    }

    public function evaluate(array|string $rule, RuleSubject $subject): bool
    {
        $rule = is_string($rule) ? json_decode($rule, associative: true, flags: JSON_THROW_ON_ERROR) : $rule;

        return $this->parser->parse($rule)->evaluate($subject);
    }

    /**
     * @return array{result: bool, leaves: array<int, array<string, mixed>>}
     */
    public function explain(array|string $rule, RuleSubject $subject): array
    {
        $rule = is_string($rule) ? json_decode($rule, associative: true, flags: JSON_THROW_ON_ERROR) : $rule;
        $expression = $this->parser->parse($rule);

        return [
            'result' => $expression->evaluate($subject),
            'leaves' => $expression->trace($subject),
        ];
    }

    /**
     * @return array{valid: bool, errors: array<int, string>}
     */
    public function isValid(array $rule): array
    {
        try {
            $this->parser->parse($rule);

            return ['valid' => true, 'errors' => []];
        } catch (\Throwable $e) {
            return ['valid' => false, 'errors' => [$e->getMessage()]];
        }
    }
}
