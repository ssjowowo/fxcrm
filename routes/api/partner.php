<?php

use Illuminate\Support\Facades\Route;

// Partner panel endpoints land per M4.3 onwards.

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'brand' => request()->attributes->get('brand')?->slug,
        'request_id' => request()->attributes->get('request_id'),
    ]);
})->name('health');
