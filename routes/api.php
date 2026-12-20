<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/google', [ApiController::class, 'google']);
    Route::post('/auth/apple', [ApiController::class, 'apple']);
    Route::post('/auth/phone', [ApiController::class, 'phone']);
    Route::get('/ads/admob/ssv', [ApiController::class, 'admobSsv']);
    Route::post('/ads/admob/ssv', [ApiController::class, 'admobSsv']);
    Route::post('/payments/app-store/verify', [ApiController::class, 'appStoreVerify']);
    Route::post('/payments/google-play/verify', [ApiController::class, 'googlePlayVerify']);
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
