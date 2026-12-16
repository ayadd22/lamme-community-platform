
<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\EventController;
use Modules\Events\Http\Controllers\OrganizerDashboardController;

// Public routes
Route::get('/events', [EventController::class, 'index'])
    ->name('events.index');

Route::get('/events/create', [EventController::class, 'create'])
    ->middleware('auth')
    ->name('events.create');

Route::get('/events/{event}', [EventController::class, 'show'])
    ->name('events.show');

Route::get('/events/{event}/cover', [EventController::class, 'cover'])
    ->name('events.cover');

// Authenticated routes
Route::middleware('auth')->group(function () {
    Route::post('/events', [EventController::class, 'store'])
        ->name('events.store');

    Route::get('/events/{event}/edit', [EventController::class, 'edit'])
        ->name('events.edit');

    Route::put('/events/{event}', [EventController::class, 'update'])
        ->name('events.update');

    Route::patch('/events/{event}/publish', [EventController::class, 'publish'])
        ->name('events.publish');

    Route::patch('/events/{event}/cancel', [EventController::class, 'cancel'])
        ->name('events.cancel');
        
    Route::get('/organizer/dashboard', [OrganizerDashboardController::class, 'index'])
        ->middleware('organizer')
        ->name('organizer.dashboard');
});
