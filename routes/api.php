<?php

use App\Http\Controllers\Api\UserAuthController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\WatchHistoryController;
use App\Http\Controllers\Api\WatchlistController;
use App\Http\Controllers\MovieController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // User Account Auth (never cached)
    Route::post('/user/register', [UserAuthController::class, 'register'])->middleware(['throttle:user-register', 'api.cache:private']);
    Route::post('/user/login', [UserAuthController::class, 'login'])->middleware(['throttle:user-login', 'api.cache:private']);

    // App update status (never cached so admin toggles take effect immediately)
    Route::get('/app-update-status', [\App\Http\Controllers\Api\AppUpdateController::class, 'status'])->middleware('api.cache:private');

    // Public app config (short 60s edge cache)
    Route::get('/app-config', [\App\Http\Controllers\Api\AppConfigController::class, 'show'])->middleware(['throttle:60,1', 'api.cache:short']);

    // Public Ads Free movies list for the mobile app (Cloudflare Edge + Browser cached)
    Route::get('/ad-free', [MovieController::class, 'apiAdFree'])->middleware(['throttle:60,1', 'api.cache:public']);

    // Authenticated user routes (strictly private / never cached)
    Route::middleware(['auth:sanctum', 'api.cache:private'])->group(function () {
        Route::post('/user/logout', [UserAuthController::class, 'logout']);

        // Plan + the download gate (the app never gets a raw download link from the movie API).
        Route::get('/user/plan', [\App\Http\Controllers\PlanController::class, 'show']);
        Route::post('/movies/{movie}/download', [\App\Http\Controllers\DownloadController::class, 'api'])
            ->middleware('throttle:downloads')
            ->whereNumber('movie');

        // Edit profile (name, bio, picture, password)
        Route::get('/user/profile', [UserProfileController::class, 'show']);
        Route::put('/user/profile', [UserProfileController::class, 'update'])->middleware('throttle:20,1');
        Route::post('/user/avatar', [UserProfileController::class, 'avatar'])->middleware('throttle:10,1');
        Route::delete('/user/avatar', [UserProfileController::class, 'destroyAvatar']);
        Route::put('/user/password', [UserProfileController::class, 'password'])->middleware('throttle:5,1');

        // Flutter app call karana /api/v1/watch-history routes
        Route::get('/watch-history', [WatchHistoryController::class, 'index']);
        Route::post('/watch-history', [WatchHistoryController::class, 'store']);
        Route::delete('/watch-history/{id}', [WatchHistoryController::class, 'destroy']);

        // Backup /user/watch-history routes
        Route::get('/user/watch-history', [WatchHistoryController::class, 'index']);
        Route::post('/user/watch-history', [WatchHistoryController::class, 'store']);
        Route::delete('/user/watch-history/{id}', [WatchHistoryController::class, 'destroy']);

        // Mobile app favourites ("My List")
        Route::get('/watchlist', [WatchlistController::class, 'index']);
        Route::get('/watchlist/check/{movieId}', [WatchlistController::class, 'check'])->whereNumber('movieId');
        Route::post('/watchlist/toggle', [WatchlistController::class, 'toggle']);
        Route::delete('/watchlist/{movieId}', [WatchlistController::class, 'destroy'])->whereNumber('movieId');
    });
});
