<?php

use Illuminate\Support\Facades\Route;
use Modules\Interactions\Http\Controllers\CommentApiController;
use Modules\Interactions\Http\Controllers\ReportApiController;

Route::prefix('api/v1')->group(function () {

    // Public comments listing
    Route::get('/events/{event}/comments', [CommentApiController::class, 'index'])
        ->name('api.v1.events.comments.index');

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/events/{event}/comments', [CommentApiController::class, 'store'])
            ->name('api.v1.events.comments.store');

        Route::delete('/events/{event}/comments/{commentId}', [CommentApiController::class, 'destroy'])
            ->name('api.v1.events.comments.destroy');

        Route::post('/events/{event}/reports', [ReportApiController::class, 'store'])
            ->name('api.v1.events.reports.store');
    });
});
