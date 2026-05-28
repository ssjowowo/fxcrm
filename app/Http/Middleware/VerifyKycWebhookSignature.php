<?php

namespace App\Http\Middleware;

use App\Domain\Kyc\KycProviderRegistry;
use App\Models\Brand;
use App\Models\KycConfiguration;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyKycWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $providerCode = (string) $request->route('provider');
        $brandSlug = (string) $request->route('brand');

        $brand = Brand::query()->where('slug', $brandSlug)->first();
        if (! $brand) {
            abort(404);
        }

        $config = KycConfiguration::query()
            ->where('brand_id', $brand->getKey())
            ->where('provider_code', $providerCode)
            ->where('is_active', true)
            ->first();

        if (! $config) {
            abort(404);
        }

        $provider = app(KycProviderRegistry::class)->for($config);

        if (! $provider->verifyWebhookSignature($request)) {
            abort(403, 'Invalid webhook signature.');
        }

        // Stash for the controller.
        $request->attributes->set('kyc_configuration', $config);
        $request->attributes->set('kyc_brand', $brand);

        return $next($request);
    }
}
