<?php

use App\Http\Controllers\Health\DeepController;
use App\Http\Controllers\Health\ReadyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/health/live', fn () => response()->json(['status' => 'ok'], 200))
    ->withoutMiddleware(\App\Http\Middleware\DetectLocale::class)
    ->name('health.live');

Route::get('/health/ready', ReadyController::class)->name('health.ready');

Route::middleware('auth')
    ->get('/health/deep', DeepController::class)
    ->name('health.deep');
