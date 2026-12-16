<?php

use Illuminate\Support\Facades\Route;
use Modules\Notifications\Http\Controllers\NotificationsApiController;

Route::prefix('api/v1')
    ->middleware('auth:sanctum')
    ->group(function () {
        Route::get('/notifications', [NotificationsApiController::class, 'index'])
            ->name('api.v1.notifications.index');

        Route::patch('/notifications/read-all', [NotificationsApiController::class, 'markAllAsRead'])
            ->name('api.v1.notifications.read-all');

        Route::patch('/notifications/{notificationId}/read', [NotificationsApiController::class, 'markAsRead'])
            ->name('api.v1.notifications.read');
    });
