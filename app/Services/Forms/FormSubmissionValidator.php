<?php

namespace App\Services\Forms;

use App\Domain\RuleEngine\RuleEvaluator;
use App\Domain\RuleEngine\Subjects\ClientRuleSubject;
use App\Domain\RuleEngine\Subjects\LeadRuleSubject;
use App\Models\Client;
use App\Models\Form;
use App\Models\Lead;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class FormSubmissionValidator
{
    public function __construct(
        private readonly RuleEvaluator $ruleEvaluator,
    ) {
    }

    /**
     * Build a Laravel validator for the submitted data against the form's
     * field definitions. Field validation_rules_json entries map to native
     * Laravel rules; a `rule_expression` key is evaluated via the Rule Engine
     * against the submitting subject and fails the field when it returns false.
     *
     * @param  array<string, mixed>  $data
     */
    public function make(Form $form, array $data, ?Model $subject = null): ValidatorContract
    {
        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($form->fields() as $field) {
            $code = $field['field_code'];
            $type = $field['type'] ?? 'text';
            $key = "data_json.{$code}";
            $required = (bool) ($field['is_required'] ?? false);
            $attributes[$key] = $field['label']['en'] ?? $code;

            $fieldRules = [$required ? 'required' : 'nullable'];

            // Address answers are a nested sub-array; require the core columns.
            if ($type === 'address') {
                $fieldRules[] = 'array';
                $rules[$key] = $fieldRules;
                if ($required) {
                    foreach (['address_line_1', 'city', 'postal_code', 'country_code'] as $sub) {
                        $rules["{$key}.{$sub}"] = ['required', 'string'];
                    }
                }

                continue;
            }

            foreach ($this->nativeRulesFor($field) as $rule) {
                $fieldRules[] = $rule;
            }

            $optionValues = $this->optionValues($field);
            if ($type === 'select' && $optionValues !== []) {
                $fieldRules[] = Rule::in($optionValues);
            }
            if ($type === 'multiselect' && $optionValues !== []) {
                $rules["{$key}.*"] = [Rule::in($optionValues)];
            }

            $rules[$key] = $fieldRules;
        }

        $validator = Validator::make(['data_json' => $data], $rules, $messages, $attributes);

        // Custom Rule-Engine expressions: fail the field if the expression is false.
        $ruleSubject = $this->ruleSubjectFor($subject);
        if ($ruleSubject !== null) {
            $validator->after(function (ValidatorContract $v) use ($form, $ruleSubject) {
                foreach ($form->fields() as $field) {
                    $expression = $field['validation_rules_json']['rule_expression'] ?? null;
                    if (! is_array($expression) || $expression === []) {
                        continue;
                    }
                    if (! $this->ruleEvaluator->evaluate($expression, $ruleSubject)) {
                        $label = $field['label']['en'] ?? $field['field_code'];
                        $v->errors()->add("data_json.{$field['field_code']}", "{$label} does not meet the required condition.");
                    }
                }
            });
        }

        return $validator;
    }

    /** @return array<int, string> */
    private function nativeRulesFor(array $field): array
    {
        $rules = [];
        $config = $field['validation_rules_json'] ?? [];

        $rules[] = match ($field['type']) {
            'email' => 'email',
            'number' => 'numeric',
            'url' => 'url',
            'boolean' => 'boolean',
            'date', 'datetime' => 'date',
            'multiselect' => 'array',
            default => 'string',
        };

        $isDate = in_array($field['type'] ?? null, ['date', 'datetime'], true);

        if (isset($config['min']) && $config['min'] !== '') {
            $rules[] = $isDate ? 'after_or_equal:'.$config['min'] : 'min:'.$config['min'];
        }
        if (isset($config['max']) && $config['max'] !== '') {
            $rules[] = $isDate ? 'before_or_equal:'.$config['max'] : 'max:'.$config['max'];
        }
        if (! empty($config['regex'])) {
            $rules[] = 'regex:'.$config['regex'];
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, string>
     */
    private function optionValues(array $field): array
    {
        return collect($field['options'] ?? [])
            ->pluck('value')
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->values()
            ->all();
    }

    private function ruleSubjectFor(?Model $subject): ClientRuleSubject|LeadRuleSubject|null
    {
        return match (true) {
            $subject instanceof Client => new ClientRuleSubject($subject),
            $subject instanceof Lead => new LeadRuleSubject($subject),
            default => null,
        };
    }
}
