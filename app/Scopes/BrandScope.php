<?php

namespace App\Scopes;

use App\Models\Brand;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BrandScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        if ($user && method_exists($user, 'hasRole') && $user->hasRole('super_admin')) {
            return;
        }

        $tenant = Filament::getTenant();

        if ($tenant instanceof Brand) {
            $builder->where($model->qualifyColumn('brand_id'), $tenant->getKey());
        }
    }
}
