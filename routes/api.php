<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\V1\BookingController;

Route::prefix('v1')->group(function () {
    Route::get('/slots', [BookingController::class, 'slots']);

    Route::middleware(['auth.gateway'])->prefix('bookings')->group(function () {
        Route::post('/hold', [BookingController::class, 'hold']);
        Route::post('/confirm', [BookingController::class, 'confirm']);
    });
});
