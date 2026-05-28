@php
    $client = auth('portal')->user();
    $tenant = \Filament\Facades\Filament::getTenant();
    $show = false;
    $url = null;

    if ($client && $tenant && ! $client->has_completed_onboarding) {
        $mode = \App\Models\BrandOnboardingSetting::forBrand($tenant->getKey())->portal_gate_mode;
        if ($mode === 'soft_banner') {
            $show = true;
            $url = \App\Filament\Portal\Pages\OnboardingWizard::getUrl(tenant: $tenant);
        }
    }
@endphp

@if ($show)
    <div style="background: rgba(245,158,11,0.12); border-bottom: 1px solid rgba(245,158,11,0.4); padding: 0.625rem 1rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
        <span style="font-size: 0.875rem; color: rgb(180 83 9);">
            Finish your onboarding to unlock full account access.
        </span>
        <a href="{{ $url }}"
           style="font-size: 0.8rem; font-weight: 600; padding: 0.3rem 0.75rem; background: #f59e0b; color: white; border-radius: 0.375rem; text-decoration: none;">
            Continue onboarding
        </a>
    </div>
@endif
