<?php

namespace App\Http\Middleware\Api;

use Illuminate\Auth\Middleware\Authenticate;

class PortalApiStack extends ApiBaseStack
{
    public function middleware(): array
    {
        // 2FA-aware middleware stub — wires fully in M5.
        return array_merge(parent::middleware(), [
            Authenticate::class.':sanctum',
            ResolveBrandContext::class,
        ]);
    }
}
