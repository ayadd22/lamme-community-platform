<?php

use Illuminate\Support\Facades\Route;
use Modules\Registrations\Http\Controllers\RegistrationWebController;
use Modules\Registrations\Http\Controllers\RegistrationOrganizerController;

Route::middleware(['web', 'auth'])->group(function () {

    // Candidate registration
    Route::post('/events/{eventId}/register', [
        RegistrationWebController::class,
        'store',
    ])->name('events.register');

    Route::delete('/events/{eventId}/register', [
        RegistrationWebController::class,
        'destroy',
    ])->name('events.unregister');

    // Organizer routes
    Route::middleware('organizer')->group(function () {

        Route::get('/organizer/events/{event}/registrations', [
            RegistrationOrganizerController::class,
            'index',
        ])->name('organizer.events.registrations');

        Route::post('/organizer/events/{event}/check-in', [
            RegistrationOrganizerController::class,
            'checkIn',
        ])->name('organizer.events.check-in');

        Route::patch('/organizer/events/{event}/registrations/{userId}/absent', [
            RegistrationOrganizerController::class,
            'markAbsent',
        ])->name('organizer.events.registrations.absent');
    });
});
