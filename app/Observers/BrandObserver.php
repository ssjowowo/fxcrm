<?php

namespace App\Observers;

use App\Models\Brand;
use Database\Seeders\RolesAndPermissionsSeeder;

class BrandObserver
{
    public function created(Brand $brand): void
    {
        app(RolesAndPermissionsSeeder::class)->seedForBrand($brand);
    }
}
