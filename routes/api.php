<?php

use App\Http\Controllers\ContestController;
use App\Http\Controllers\UssdController;
use Illuminate\Support\Facades\Route;

/*
| Server-to-server endpoints (all under /api, no session, no CSRF).
|
|  POST /api/ussd              Arkesel USSD portal callback URL (vote + standings)
|  POST /api/webhooks/paystack Paystack webhook URL (signed with the secret key)
*/

Route::match(['get', 'post'], '/ussd', [UssdController::class, 'handle'])
    ->middleware('throttle:600,1')
    ->name('ussd.contests');

Route::post('/webhooks/paystack', [ContestController::class, 'webhook'])->name('webhooks.paystack');
