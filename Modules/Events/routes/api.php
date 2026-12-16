<?php

use Illuminate\Support\Facades\Route;
use Modules\Events\Http\Controllers\EventApiController;

Route::prefix('api/v1')->group(function () {
    Route::get('/events', [EventApiController::class, 'index'])
        ->name('api.v1.events.index');

    Route::get('/events/{event}', [EventApiController::class, 'show'])
        ->name('api.v1.events.show');
});
