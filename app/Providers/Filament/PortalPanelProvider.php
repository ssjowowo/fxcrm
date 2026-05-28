<?php

namespace App\Providers\Filament;

use App\Filament\Portal\Auth\Register;
use App\Http\Middleware\EnsureMandatoryFormsSubmitted;
use App\Http\Middleware\EnsureOnboardingComplete;
use App\Models\Brand;
use App\Services\Theme\MaterialThemeRenderer;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')
            ->path('portal')
            ->authGuard('portal')
            ->login()
            ->registration(Register::class)
            ->darkMode()
            ->maxContentWidth(Width::Full)
            ->colors([
                'primary' => Color::Sky,
            ])
            ->tenant(Brand::class, slugAttribute: 'slug')
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\\Filament\\Portal\\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\\Filament\\Portal\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Portal/Widgets'), for: 'App\\Filament\\Portal\\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureOnboardingComplete::class,
                EnsureMandatoryFormsSubmitted::class,
            ])
            ->viteTheme('resources/css/filament/portal/theme.css')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => app(MaterialThemeRenderer::class)
                    ->render(Filament::getTenant() instanceof Brand ? Filament::getTenant() : null),
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.portal.partials.locale-switcher'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_AFTER,
                fn () => view('filament.portal.partials.onboarding-banner'),
            );
    }
}
