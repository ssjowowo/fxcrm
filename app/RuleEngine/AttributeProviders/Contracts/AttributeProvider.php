<?php

namespace App\RuleEngine\AttributeProviders\Contracts;

interface AttributeProvider
{
    public function key(): string;

    public function describe(): string;

    public function resolve(mixed $subject): mixed;

    /**
     * One of: 'string', 'number', 'boolean', 'date', 'array'.
     */
    public function valueType(): string;

    /**
     * Class names of subjects this attribute is compatible with.
     *
     * @return array<int, class-string>
     */
    public function subjectTypes(): array;

    /**
     * One of: 'field' (raw DB column), 'derived' (computed), 'custom' (CustomField).
     */
    public function category(): string;
}
