<?php

namespace App\Concerns;

use App\Models\Brand;
use App\Scopes\BrandScope;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBrand
{
    public static function bootBelongsToBrand(): void
    {
        static::addGlobalScope(new BrandScope);

        static::creating(function ($model) {
            if (! $model->brand_id) {
                $tenant = Filament::getTenant();
                if ($tenant instanceof Brand) {
                    $model->brand_id = $tenant->getKey();
                }
            }
        });
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
