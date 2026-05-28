<?php

namespace App\Domain\RuleEngine;

final class RuleAttribute
{
    /**
     * @param  array<int, class-string>  $compatibleSubjectTypes
     */
    public function __construct(
        public readonly string $code,
        public readonly string $valueType,
        public readonly string $providerClass,
        public readonly array $compatibleSubjectTypes,
        public readonly string $description = '',
    ) {
    }

    public function isCompatibleWith(string $subjectClass): bool
    {
        return in_array($subjectClass, $this->compatibleSubjectTypes, true);
    }
}
