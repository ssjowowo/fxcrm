<?php

namespace App\RuleEngine\AttributeProviders\Common;

use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;

class ModelFieldProvider implements AttributeProvider
{
    public function __construct(
        private readonly string $subjectClass,
        private readonly string $column,
        private readonly string $keyPrefix,
        private readonly string $valueType,
    ) {
    }

    public function key(): string
    {
        return "{$this->keyPrefix}.{$this->column}";
    }

    public function describe(): string
    {
        return "Raw field `{$this->column}` from ".class_basename($this->subjectClass);
    }

    public function resolve(mixed $subject): mixed
    {
        if (! is_object($subject)) {
            return null;
        }

        $value = $subject->{$this->column} ?? null;

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }

    public function valueType(): string
    {
        return $this->valueType;
    }

    public function subjectTypes(): array
    {
        return [$this->subjectClass];
    }

    public function category(): string
    {
        return 'field';
    }
}
