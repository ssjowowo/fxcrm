<?php

use Illuminate\Support\Facades\Route;

// Client portal endpoints land per M1.2 onwards.

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'brand' => request()->attributes->get('brand')?->slug,
        'request_id' => request()->attributes->get('request_id'),
    ]);
})->name('health');
