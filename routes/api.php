<?php

use App\Http\Controllers\Api\GooglePayEventController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api.token', 'throttle:500,1'])->group(function () {
    Route::post('/create-order', [OrderController::class, 'store']);
    Route::post('/check-order-status', [OrderController::class, 'status']);
    Route::post('/instance/events/google-pay', [GooglePayEventController::class, 'store']);
    Route::match(['get', 'post'], '/instance/verify/google-pay', [GooglePayEventController::class, 'index']);
});
