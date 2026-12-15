<?php

use Illuminate\Support\Facades\Route;
use Modules\Communities\Http\Controllers\CommunityController;

Route::middleware('auth')->group(function () {
    Route::resource('communities', CommunityController::class);

    Route::post(
        'communities/{community}/join',
        [CommunityController::class, 'join']
    )->name('communities.join');

    Route::delete(
        'communities/{community}/leave',
        [CommunityController::class, 'leave']
    )->name('communities.leave');
});
