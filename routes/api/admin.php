<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'brand' => request()->attributes->get('brand')?->slug,
        'request_id' => request()->attributes->get('request_id'),
    ]);
})->name('health');
