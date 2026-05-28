<?php

namespace App\Http\Middleware;

use App\Filament\Portal\Pages\OnboardingWizard;
use App\Models\BrandOnboardingSetting;
use App\Models\Client;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = auth('portal')->user();

        if (! $client instanceof Client || $client->has_completed_onboarding) {
            return $next($request);
        }

        $tenant = Filament::getTenant();
        if (! $tenant) {
            return $next($request);
        }

        $mode = BrandOnboardingSetting::forBrand($tenant->getKey())->portal_gate_mode;

        if ($mode !== 'hard_redirect') {
            // soft_banner: a render hook surfaces the banner; never redirect.
            return $next($request);
        }

        $wizardUrl = OnboardingWizard::getUrl(tenant: $tenant);

        // Allow the wizard itself + logout to avoid a redirect loop.
        if ($request->fullUrlIs($wizardUrl.'*') || $request->routeIs('filament.portal.auth.logout')) {
            return $next($request);
        }

        return redirect($wizardUrl);
    }
}
