<?php

namespace App\Http\Middleware\Api;

use App\Exceptions\ApiException;
use App\Http\ApiErrorCode;
use App\Models\Brand;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class ResolveBrandContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $request->route('brand') ?? $request->header('X-Brand');

        if (! $slug) {
            throw new ApiException(ApiErrorCode::BAD_REQUEST, 'Brand context is required. Provide a brand slug in path or X-Brand header.');
        }

        $brand = Brand::query()->where('slug', $slug)->where('is_active', true)->first();

        if (! $brand) {
            throw new ApiException(ApiErrorCode::BRAND_NOT_FOUND, "Brand '{$slug}' not found.");
        }

        Filament::setTenant($brand, isQuiet: true);
        app(PermissionRegistrar::class)->setPermissionsTeamId($brand->getKey());

        $request->attributes->set('brand', $brand);

        return $next($request);
    }
}
