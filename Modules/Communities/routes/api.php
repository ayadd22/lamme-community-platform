<?php

use Illuminate\Support\Facades\Route;
use Modules\Communities\Http\Controllers\CommunityApiController;

Route::prefix('api/v1')->middleware('auth:sanctum')->group(function () {
    Route::get('/communities', [CommunityApiController::class, 'index'])
        ->name('api.v1.communities.index');

    Route::post('/communities', [CommunityApiController::class, 'store'])
        ->name('api.v1.communities.store');

    Route::get('/communities/{community}', [CommunityApiController::class, 'show'])
        ->name('api.v1.communities.show');

    Route::put('/communities/{community}', [CommunityApiController::class, 'update'])
        ->name('api.v1.communities.update');

    Route::delete('/communities/{community}', [CommunityApiController::class, 'destroy'])
        ->name('api.v1.communities.destroy');

    Route::post('/communities/{community}/join', [CommunityApiController::class, 'join'])
        ->name('api.v1.communities.join');

    Route::delete('/communities/{community}/leave', [CommunityApiController::class, 'leave'])
        ->name('api.v1.communities.leave');
});
