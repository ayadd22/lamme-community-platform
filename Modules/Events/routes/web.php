<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\EventController;

Route::get('/events', [EventController::class, 'index'])
    ->name('events.index');

Route::get('/events/{event}', [EventController::class, 'show'])
    ->name('events.show');

Route::get('/events/{event}/cover', [EventController::class, 'cover'])
    ->name('events.cover');

Route::middleware('auth')->group(function () {
    Route::post('/events', [EventController::class, 'store'])
        ->name('events.store');

    Route::put('/events/{event}', [EventController::class, 'update'])
        ->name('events.update');

    Route::patch('/events/{event}/publish', [EventController::class, 'publish'])
        ->name('events.publish');

    Route::patch('/events/{event}/cancel', [EventController::class, 'cancel'])
        ->name('events.cancel');
});
