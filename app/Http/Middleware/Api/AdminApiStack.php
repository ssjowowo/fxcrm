<?php

namespace App\Http\Middleware\Api;

use Illuminate\Auth\Middleware\Authenticate;

class AdminApiStack extends ApiBaseStack
{
    public function middleware(): array
    {
        return array_merge(parent::middleware(), [
            Authenticate::class.':sanctum',
            ResolveBrandContext::class,
        ]);
    }
}
