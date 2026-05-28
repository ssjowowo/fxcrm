<?php

namespace App\Filament\CustomFields;

use App\Models\Brand;
use App\Models\CustomField;

class CustomFieldValidationMerger
{
    /** @return array<string, mixed> */
    public static function rulesFor(string $modelClass, ?Brand $brand = null): array
    {
        $rules = [];

        $fields = CustomField::query()
            ->where('model_type', $modelClass)
            ->where('is_active', true)
            ->whereIn('brand_id', array_filter([$brand?->getKey(), null], fn ($v) => $v !== false))
            ->get();

        foreach ($fields as $field) {
            $key = "custom_fields.{$field->code}";
            $fieldRules = self::baseRulesForType($field->type);

            if ($field->is_required) {
                array_unshift($fieldRules, 'required');
            } else {
                array_unshift($fieldRules, 'nullable');
            }

            foreach ($field->validation_rules_json ?? [] as $name => $arg) {
                $fieldRules[] = $arg !== null && $arg !== '' ? "{$name}:{$arg}" : $name;
            }

            $rules[$key] = $fieldRules;
        }

        return $rules;
    }

    private static function baseRulesForType(string $type): array
    {
        return match ($type) {
            'text', 'textarea' => ['string'],
            'number' => ['numeric'],
            'email' => ['email'],
            'phone' => ['string', 'max:40'],
            'url' => ['url'],
            'select' => ['string'],
            'multiselect' => ['array'],
            'boolean' => ['boolean'],
            'date', 'datetime' => ['date'],
            'file' => ['array'],
            default => [],
        };
    }
}
