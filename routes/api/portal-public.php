<?php

use App\Http\Controllers\Api\Portal\LeadCaptureController;
use Illuminate\Support\Facades\Route;

Route::post('leads/capture', LeadCaptureController::class)->name('leads.capture');
