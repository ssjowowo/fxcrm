<?php

namespace App\RuleEngine\AttributeProviders;

use App\RuleEngine\AttributeProviders\Contracts\AttributeProvider;
use RuntimeException;

class AttributeProviderRegistry
{
    /** @var array<string, AttributeProvider> */
    private array $providers = [];

    public function register(AttributeProvider $provider): void
    {
        $this->providers[$provider->key()] = $provider;
    }

    public function registerIfMissing(AttributeProvider $provider): void
    {
        if (! isset($this->providers[$provider->key()])) {
            $this->providers[$provider->key()] = $provider;
        }
    }

    public function get(string $key): AttributeProvider
    {
        return $this->providers[$key]
            ?? throw new RuntimeException("No attribute provider registered for key '{$key}'.");
    }

    public function has(string $key): bool
    {
        return isset($this->providers[$key]);
    }

    /** @return array<int, string> */
    public function keys(): array
    {
        return array_keys($this->providers);
    }

    /** @return array<int, AttributeProvider> */
    public function all(): array
    {
        return array_values($this->providers);
    }

    /**
     * Return providers compatible with the given subject class.
     *
     * @param  class-string  $subjectClass
     * @return array<int, AttributeProvider>
     */
    public function getCompatibleAttributes(string $subjectClass): array
    {
        return array_values(array_filter(
            $this->providers,
            fn (AttributeProvider $p) => method_exists($p, 'subjectTypes')
                ? in_array($subjectClass, $p->subjectTypes(), true)
                : true,
        ));
    }
}
