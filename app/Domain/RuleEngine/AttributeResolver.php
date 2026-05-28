<?php

namespace App\Domain\RuleEngine;

use App\Domain\RuleEngine\Subjects\RuleSubject;
use App\RuleEngine\AttributeProviders\AttributeProviderRegistry;
use RuntimeException;

class AttributeResolver
{
    /** @var array<string, mixed> */
    private array $cache = [];

    public function __construct(
        private readonly AttributeProviderRegistry $registry,
    ) {
    }

    public function resolve(string $attributeCode, RuleSubject $subject): mixed
    {
        $cacheKey = sprintf(
            '%s:%s:%s',
            $subject->subjectClass(),
            $subject->getModel()->getKey() ?? 'unsaved',
            $attributeCode,
        );

        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        // Custom-field dynamic codes: `lead.custom.{code}` / `client.custom.{code}`
        if (preg_match('/^(lead|client)\.custom\.(.+)$/', $attributeCode, $matches)) {
            $fieldCode = $matches[2];
            $value = method_exists($subject->getModel(), 'customField')
                ? $subject->getModel()->customField($fieldCode)
                : null;

            return $this->cache[$cacheKey] = $value;
        }

        // Dynamic parametric attributes resolved off the subject model. The key
        // tail is passed as the method argument(s). Added incrementally per
        // milestone (M2 forms / documents / onboarding / screening).
        if ($dynamic = $this->resolveDynamic($attributeCode, $subject)) {
            return $this->cache[$cacheKey] = $dynamic['value'];
        }

        if (! $this->registry->has($attributeCode)) {
            if ($this->isStrict()) {
                throw new RuntimeException("No attribute provider registered for '{$attributeCode}'.");
            }

            return $this->cache[$cacheKey] = null;
        }

        $provider = $this->registry->get($attributeCode);

        $compatibleTypes = method_exists($provider, 'subjectTypes') ? $provider->subjectTypes() : [];
        if (! empty($compatibleTypes) && ! in_array($subject->subjectClass(), $compatibleTypes, true)) {
            if ($this->isStrict()) {
                throw new RuntimeException("Attribute '{$attributeCode}' not compatible with subject {$subject->subjectClass()}.");
            }

            return $this->cache[$cacheKey] = null;
        }

        return $this->cache[$cacheKey] = $provider->resolve($subject->getModel());
    }

    /**
     * Resolve dotted parametric attributes against subject-model helper methods.
     * Returns ['value' => mixed] when handled, or null when the pattern is unknown.
     *
     * @return array{value: mixed}|null
     */
    private function resolveDynamic(string $attributeCode, RuleSubject $subject): ?array
    {
        $model = $subject->getModel();

        // client.form_status.{code}  → latest submission status (string)
        if (preg_match('/^(lead|client)\.form_status\.(.+)$/', $attributeCode, $m)) {
            return ['value' => method_exists($model, 'formStatus') ? $model->formStatus($m[2]) : null];
        }

        // client.submitted_form.{code}  → boolean
        if (preg_match('/^(lead|client)\.submitted_form\.(.+)$/', $attributeCode, $m)) {
            return ['value' => method_exists($model, 'hasSubmittedForm') ? $model->hasSubmittedForm($m[2]) : false];
        }

        // client.has_document.{type_code}[.{status}]  → boolean
        if (preg_match('/^client\.has_document\.([^.]+)(?:\.(.+))?$/', $attributeCode, $m)) {
            $status = $m[2] ?? 'approved';

            return ['value' => method_exists($model, 'hasDocument') ? $model->hasDocument($m[1], $status) : false];
        }

        // client.in_onboarding_flow.{code}  → boolean
        if (preg_match('/^client\.in_onboarding_flow\.(.+)$/', $attributeCode, $m)) {
            return ['value' => method_exists($model, 'inOnboardingFlow') ? $model->inOnboardingFlow($m[1]) : false];
        }

        // client.onboarding_step.{code}  → string (current step type)
        if (preg_match('/^client\.onboarding_step\.(.+)$/', $attributeCode, $m)) {
            return ['value' => method_exists($model, 'onboardingStep') ? $model->onboardingStep($m[1]) : null];
        }

        return null;
    }

    public function isStrict(): bool
    {
        return (bool) config('rule-engine.strict_attribute_resolution', false);
    }

    public function clear(): void
    {
        $this->cache = [];
    }
}
