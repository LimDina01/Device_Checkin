<?php

use App\Http\Controllers\Api\MiniAppController;
use Illuminate\Support\Facades\Route;

// Called from the Mini App with Telegram initData (no cookies / CSRF).
Route::middleware(['office', 'throttle:30,1'])->group(function () {
    Route::post('/session', [MiniAppController::class, 'session']);
    Route::post('/register', [MiniAppController::class, 'register']);
    Route::post('/checkin', [MiniAppController::class, 'checkin']);
    Route::post('/pairing-code', [MiniAppController::class, 'pairingCode']);
});
