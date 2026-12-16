<?php

use Illuminate\Support\Facades\Route;
use Modules\Registrations\Http\Controllers\RegistrationController;

Route::prefix('api/v1')->middleware('auth:sanctum')->group(function () {
    Route::post('/events/{eventId}/registrations', [RegistrationController::class, 'store'])
        ->name('registrations.store');

    Route::delete('/events/{eventId}/registrations', [RegistrationController::class, 'destroy'])
        ->name('registrations.destroy');

    Route::post('/events/{eventId}/registrations/check-in', [RegistrationController::class, 'checkIn'])
        ->name('registrations.check-in');

    Route::patch('/events/{eventId}/registrations/{userId}/absent', [RegistrationController::class, 'markAbsent'])
        ->name('registrations.absent');
});
