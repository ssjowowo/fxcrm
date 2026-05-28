<?php

namespace App\Http\Middleware\Api;

use Illuminate\Auth\Middleware\Authenticate;

class PartnerApiStack extends ApiBaseStack
{
    public function middleware(): array
    {
        // Step-up-token middleware stub — wires fully in M5.
        return array_merge(parent::middleware(), [
            Authenticate::class.':sanctum',
            ResolveBrandContext::class,
        ]);
    }
}
