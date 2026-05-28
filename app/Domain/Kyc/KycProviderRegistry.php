<?php

namespace App\Domain\Kyc;

use App\Domain\Kyc\Contracts\KycProvider;
use App\Domain\Kyc\Providers\NullKycProvider;
use App\Models\KycConfiguration;

class KycProviderRegistry
{
    /** @var array<string, class-string<KycProvider>> */
    private array $providers = [];

    public function register(string $code, string $providerClass): void
    {
        $this->providers[$code] = $providerClass;
    }

    /** Resolve the adapter for a KYC configuration. */
    public function for(KycConfiguration $configuration): KycProvider
    {
        return $this->make($configuration->provider_code, $configuration);
    }

    public function make(string $code, ?KycConfiguration $configuration = null): KycProvider
    {
        $class = $this->providers[$code] ?? NullKycProvider::class;

        return app()->makeWith($class, $configuration ? ['configuration' => $configuration] : []);
    }

    /** @return array<int, string> */
    public function registeredCodes(): array
    {
        return array_keys($this->providers);
    }
}
