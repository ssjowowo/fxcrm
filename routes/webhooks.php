<?php

use Illuminate\Support\Facades\Route;

// Webhook receivers land per feature epic (M2.3 KYC, M3.2 PSP, M3.5 trading,
// M6.1 notifications). Each receiver lives under /webhooks/{provider}.

Route::post('/ping', function () {
    return response()->json([
        'received' => true,
        'request_id' => request()->attributes->get('request_id'),
    ]);
})->name('ping');

// M2.3 — KYC provider webhooks. Signature verified per-provider + per-brand.
Route::post('/kyc/{provider}/{brand}', \App\Http\Controllers\Webhooks\KycWebhookController::class)
    ->middleware(\App\Http\Middleware\VerifyKycWebhookSignature::class)
    ->name('kyc');
