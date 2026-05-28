<?php

namespace App\Http\Middleware;

use App\Models\Brand;
use App\Models\Language;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class DetectLocale
{
    public const COOKIE_NAME = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolve($request);

        if ($locale) {
            app()->setLocale($locale);
        }

        return $next($request);
    }

    private function resolve(Request $request): ?string
    {
        $active = $this->activeCodes();

        $candidates = [
            $request->query('locale'),
            $request->user()?->locale,
            $request->cookie(self::COOKIE_NAME),
            $this->fromAcceptLanguage($request, $active),
            $this->fromTenant(),
            config('app.fallback_locale', 'en'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && in_array($candidate, $active, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function activeCodes(): array
    {
        return Cache::remember('languages:active-codes', 300, fn () => Language::query()
            ->where('is_active', true)
            ->pluck('code')
            ->all());
    }

    private function fromAcceptLanguage(Request $request, array $active): ?string
    {
        foreach ($request->getLanguages() as $tag) {
            $code = substr((string) $tag, 0, 2);
            if (in_array($code, $active, true)) {
                return $code;
            }
        }

        return null;
    }

    private function fromTenant(): ?string
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Brand ? $tenant->default_locale : null;
    }
}
