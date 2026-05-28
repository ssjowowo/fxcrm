<?php

namespace App\Filament\Portal\Pages;

use App\Domain\Kyc\KycProviderRegistry;
use App\Models\Client;
use App\Models\KycConfiguration;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class KycVerification extends Page
{
    protected string $view = 'filament.portal.pages.kyc-verification';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?int $navigationSort = 40;

    protected static ?string $title = 'Identity Verification';

    public ?string $hostedUrl = null;

    public function mount(): void
    {
        $client = auth('portal')->user();

        $config = KycConfiguration::query()
            ->where('brand_id', $client->brand_id)
            ->where('is_active', true)
            ->first();

        $provider = $config
            ? app(KycProviderRegistry::class)->for($config)
            : app(KycProviderRegistry::class)->make('null');

        $this->hostedUrl = $provider->getHostedFlowUrl($client);
    }
}
