<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AdController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BootstrapController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\EpisodeController;
use App\Http\Controllers\Api\V1\InboxController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\RewardController;
use App\Http\Controllers\Api\V1\SupportController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile app API (v1) — mirrors the original DrameReel app contract.
|--------------------------------------------------------------------------
| Everything requires X-App-Key + X-App-Platform headers (app.api middleware).
| AdMob's SSV callback is the only route without the app key.
*/

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/ads/admob/ssv', [AdController::class, 'ssv']);
    Route::post('/ads/admob/ssv', [AdController::class, 'ssv']);

    Route::middleware('app.api')->group(function () {
        // Bootstrap
        Route::get('/app-config', [BootstrapController::class, 'appConfig']);
        Route::get('/settings', [BootstrapController::class, 'settings']);
        Route::get('/languages', [BootstrapController::class, 'languages']);
        Route::get('/translations', [BootstrapController::class, 'translations']);

        // Catalog (works anonymously; token optional for per-user flags)
        Route::get('/home', [CatalogController::class, 'home']);
        Route::get('/genres', [CatalogController::class, 'genres']);
        Route::get('/series', [CatalogController::class, 'seriesIndex']);
        Route::get('/series/{slug}', [CatalogController::class, 'seriesShow']);
        Route::get('/search', [CatalogController::class, 'search']);
        Route::get('/search/trending', [CatalogController::class, 'searchTrending']);
        Route::get('/recommendations', [CatalogController::class, 'recommendations']);
        Route::get('/watch/{slug}', [CatalogController::class, 'watch']);
        Route::get('/coin-packages', [WalletController::class, 'coinPackages']);
        Route::get('/membership-packages', [WalletController::class, 'membershipPackages']);
        Route::get('/payments/providers', [WalletController::class, 'providers']);

        // Auth (public)
        Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:api-auth');
        Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:api-auth');
        Route::post('/auth/google', [AuthController::class, 'google'])->middleware('throttle:api-auth');
        Route::post('/auth/phone', [AuthController::class, 'phone'])->middleware('throttle:api-auth');
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:api-auth');
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:api-auth');
        Route::post('/auth/2fa/verify', [AuthController::class, 'twoFactorVerify'])->middleware('throttle:api-auth');

        // Authenticated
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::post('/auth/refresh', [AuthController::class, 'refresh']);
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::delete('/auth/account', [AuthController::class, 'destroyAccount']);
            Route::post('/auth/password/update', [AuthController::class, 'updatePassword']);
            Route::post('/auth/email-otp/resend', [AuthController::class, 'resendEmailOtp']);
            Route::post('/auth/email-otp/verify', [AuthController::class, 'verifyEmailOtp']);
            Route::post('/auth/2fa/setup', [AuthController::class, 'twoFactorSetup']);
            Route::post('/auth/2fa/confirm', [AuthController::class, 'twoFactorConfirm']);
            Route::post('/auth/2fa/disable', [AuthController::class, 'twoFactorDisable']);

            Route::put('/profile', [AccountController::class, 'updateProfile']);
            Route::post('/profile/avatar', [AccountController::class, 'uploadAvatar']);
            Route::delete('/profile/avatar', [AccountController::class, 'deleteAvatar']);

            Route::get('/notification-settings', [InboxController::class, 'notificationSettings']);
            Route::put('/notification-settings', [InboxController::class, 'updateNotificationSettings']);

            Route::get('/my-list', [LibraryController::class, 'myList']);
            Route::get('/my-list/ids', [LibraryController::class, 'myListIds']);
            Route::post('/my-list/{series}/toggle', [LibraryController::class, 'toggle']);

            Route::get('/continue-watching', [LibraryController::class, 'continueWatching']);
            Route::delete('/continue-watching', [LibraryController::class, 'clearContinueWatching']);
            Route::delete('/continue-watching/{series}', [LibraryController::class, 'destroyContinueWatching']);

            Route::put('/watch/progress', [LibraryController::class, 'progress']);

            Route::post('/series/{series}/like', [CatalogController::class, 'like']);
            Route::post('/search/track', [CatalogController::class, 'searchTrack']);

            Route::post('/episodes/{episode}/unlock', [EpisodeController::class, 'unlock']);
            Route::post('/episodes/{episode}/report', [EpisodeController::class, 'report']);

            Route::post('/payments/checkout', [WalletController::class, 'checkout']);
            Route::get('/payments/orders/{order}', [WalletController::class, 'orderShow']);
            Route::post('/payments/google-play/verify', [WalletController::class, 'googlePlayVerify']);
            Route::post('/payments/app-store/verify', [WalletController::class, 'appStoreVerify']);
            Route::get('/wallet/payment-orders', [WalletController::class, 'paymentOrders']);
            Route::get('/wallet/unlocked-episodes', [WalletController::class, 'unlockedEpisodes']);

            Route::get('/rewards/config', [RewardController::class, 'config']);
            Route::post('/rewards/checkin', [RewardController::class, 'checkin']);
            Route::post('/rewards/tasks/{task}/claim', [RewardController::class, 'claimTask']);
            Route::get('/referral', [RewardController::class, 'referral']);
            Route::post('/referral/redeem', [RewardController::class, 'redeem']);
            Route::post('/ads/ticket', [RewardController::class, 'adTicket']);

            Route::get('/inbox', [InboxController::class, 'index']);
            Route::get('/inbox/unread-count', [InboxController::class, 'unreadCount']);
            Route::post('/inbox/read-all', [InboxController::class, 'readAll']);
            Route::post('/inbox/{id}/read', [InboxController::class, 'read']);
            Route::delete('/inbox/{id}', [InboxController::class, 'destroy']);

            Route::get('/devices', [DeviceController::class, 'index']);
            Route::post('/devices/logout-all', [DeviceController::class, 'logoutAll']);
            Route::delete('/devices/logout-all', [DeviceController::class, 'logoutAll']);
            Route::delete('/devices/{device}', [DeviceController::class, 'destroy']);
            Route::post('/device/register', [DeviceController::class, 'register']);
            Route::post('/device/push-token', [DeviceController::class, 'pushToken']);

            Route::get('/support/tickets', [SupportController::class, 'index']);
            Route::post('/support/tickets', [SupportController::class, 'store']);
            Route::get('/support/tickets/{ticket}', [SupportController::class, 'show']);
            Route::post('/support/tickets/{ticket}/reply', [SupportController::class, 'reply']);
        });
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
