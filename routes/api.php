<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\V1\AppConfigController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\EpisodeController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\RewardController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public app bootstrap & catalog
    Route::get('/app/config', [AppConfigController::class, 'show']);
    Route::get('/home', [CatalogController::class, 'home']);
    Route::get('/categories', [CatalogController::class, 'categories']);
    Route::get('/series', [CatalogController::class, 'index']);
    Route::get('/series/{slug}', [CatalogController::class, 'show']);
    Route::get('/episodes/{episode}', [EpisodeController::class, 'show']);
    Route::get('/coin-packages', [WalletController::class, 'coinPackages']);
    Route::get('/membership-packages', [WalletController::class, 'membershipPackages']);

    // Authentication
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/auth/google', [ApiController::class, 'google']);
    Route::post('/auth/apple', [ApiController::class, 'apple']);
    Route::post('/auth/phone', [ApiController::class, 'phone']);

    // Store / ad platform callbacks
    Route::get('/ads/admob/ssv', [ApiController::class, 'admobSsv']);
    Route::post('/ads/admob/ssv', [ApiController::class, 'admobSsv']);
    Route::post('/payments/app-store/verify', [ApiController::class, 'appStoreVerify']);
    Route::post('/payments/google-play/verify', [ApiController::class, 'googlePlayVerify']);

    // Authenticated app user
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);

        Route::post('/episodes/{episode}/unlock', [EpisodeController::class, 'unlock']);
        Route::post('/episodes/{episode}/start', [EpisodeController::class, 'start']);
        Route::post('/episodes/{episode}/progress', [EpisodeController::class, 'progress']);
        Route::post('/episodes/{episode}/report', [EpisodeController::class, 'report']);

        Route::get('/my-list', [LibraryController::class, 'myList']);
        Route::post('/series/{series}/favorite', [LibraryController::class, 'toggleFavorite']);
        Route::post('/series/{series}/like', [LibraryController::class, 'toggleLike']);
        Route::get('/history', [LibraryController::class, 'history']);
        Route::delete('/history/{series}', [LibraryController::class, 'removeHistory']);

        Route::get('/wallet', [WalletController::class, 'wallet']);
        Route::post('/checkout', [WalletController::class, 'checkout']);
        Route::get('/rewards', [RewardController::class, 'index']);
        Route::post('/rewards/checkin', [RewardController::class, 'checkin']);
        Route::post('/rewards/tasks/{task}/complete', [RewardController::class, 'completeTask']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
        Route::post('/notifications/{id}/read', [NotificationController::class, 'read']);
        Route::post('/devices', [NotificationController::class, 'registerDevice']);
    });
});

Route::prefix('webhooks')->group(function () {
    Route::post('/paystack', [WebhookController::class, 'paystack']);
    Route::post('/stripe', [WebhookController::class, 'stripe']);
    Route::post('/paypal', [WebhookController::class, 'paypal']);
    Route::post('/flutterwave', [WebhookController::class, 'flutterwave']);
    Route::post('/razorpay', [WebhookController::class, 'razorpay']);
    Route::post('/google_play', [WebhookController::class, 'googlePlay']);
    Route::post('/store/app-store', [WebhookController::class, 'appStore']);
    Route::post('/store/google-play', [WebhookController::class, 'googlePlay']);
});
