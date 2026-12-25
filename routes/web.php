<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdvertiseController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\EpisodeReportController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PushNotificationController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SeriesController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\VastController;
use App\Http\Controllers\WatchController;
use App\Http\Controllers\WebPushController;
use Illuminate\Support\Facades\Route;

Route::get('/manifest.webmanifest', [PublicController::class, 'manifest'])->name('pwa.manifest');
Route::post('/push/subscribe', [WebPushController::class, 'subscribe'])->middleware('throttle:30,1')->name('webpush.subscribe');
Route::post('/push/unsubscribe', [WebPushController::class, 'unsubscribe'])->middleware('throttle:60,1')->name('webpush.unsubscribe');
Route::get('/ads/vast-proxy', [VastController::class, 'proxy'])->middleware('throttle:60,1')->name('ads.vast.proxy');

// Auth stays reachable while maintenance mode is on, otherwise nobody could sign in to switch it off.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::get('/login/2fa', [AuthController::class, 'showTwoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:two-factor')->name('login.2fa.verify');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register')->name('register.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/reset-password', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:password-reset')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/auth/google', [AuthController::class, 'googleRedirect'])->middleware('throttle:20,1')->name('social.google');
Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->middleware('throttle:20,1')->name('social.google.callback');
Route::get('/auth/{provider}', [AuthController::class, 'socialStub'])->name('social.stub');

Route::middleware('maintenance')->group(function () {
    Route::get('/', [PublicController::class, 'home'])->name('home');
    Route::get('/dramas', [PublicController::class, 'dramas'])->name('dramas');
    Route::get('/genres', [PublicController::class, 'genres'])->name('genres');
    Route::get('/category/{slug}', [PublicController::class, 'category'])->name('category');
    Route::get('/search', [PublicController::class, 'search'])->name('search');
    Route::get('/p/{slug}', [PublicController::class, 'staticPage'])->name('page');
    Route::get('/advertise', [AdvertiseController::class, 'index'])->name('advertise');
    Route::get('/lang/{code}', [PublicController::class, 'switchLanguage'])->name('lang');
    Route::get('/watch/{slug}', [WatchController::class, 'show'])->name('watch');
    Route::get('/video-stream', [WatchController::class, 'stream'])->name('video.stream');


    Route::get('/my-list', [AccountController::class, 'myList'])->name('my-list');

    Route::middleware('auth')->group(function () {
        Route::post('/series/{series}/favorite', [WatchController::class, 'favorite'])->name('series.favorite');
        Route::post('/series/{series}/like', [WatchController::class, 'like'])->name('series.like');
        Route::put('/watch-progress', [WatchController::class, 'watchProgress'])->name('watch.progress');
        Route::delete('/continue-watching/{series}', [WatchController::class, 'removeHistory'])->name('continue.destroy');
        Route::post('/watch/{episode}/report', [WatchController::class, 'report'])->name('watch.report');
        Route::post('/watch/{episode}/ad-ticket', [WatchController::class, 'adTicket'])->middleware('throttle:30,1')->name('watch.ad-ticket');
        Route::post('/unlock-episode/{episode}', [WatchController::class, 'unlock'])->name('episode.unlock');
        Route::post('/advertise', [AdvertiseController::class, 'book'])->middleware('throttle:10,1')->name('advertise.book');

        Route::get('/my-account', [AccountController::class, 'myAccount'])->name('my-account');
        Route::post('/my-account/update', [AccountController::class, 'updateProfile'])->name('my-account.update');
        Route::post('/my-account/password', [AccountController::class, 'updatePassword'])->name('my-account.password');
        Route::post('/my-account/2fa/enable', [AccountController::class, 'enable2fa'])->name('my-account.2fa.enable');
        Route::post('/my-account/2fa/confirm', [AccountController::class, 'confirm2fa'])->name('my-account.2fa.confirm');
        Route::post('/my-account/2fa/disable', [AccountController::class, 'disable2fa'])->name('my-account.2fa.disable');
        Route::get('/wallet', [AccountController::class, 'wallet'])->name('wallet');
        Route::post('/wallet/checkout', [AccountController::class, 'checkout'])->name('wallet.checkout');
        Route::get('/wallet/pay/{transaction}', [AccountController::class, 'showPay'])->name('wallet.pay');
        Route::get('/wallet/paystack/callback', [AccountController::class, 'paystackCallback'])->name('wallet.paystack.callback');
        Route::post('/wallet/pay/{transaction}/complete', [AccountController::class, 'completePay'])->name('wallet.pay.complete');
        Route::post('/wallet/pay/{transaction}/cancel', [AccountController::class, 'cancelPay'])->name('wallet.pay.cancel');
        Route::get('/wallet/transactions/{transaction}/invoice', [AccountController::class, 'invoice'])->name('wallet.invoice');
        Route::get('/earn-rewards', [AccountController::class, 'earnRewards'])->name('earn-rewards');
        Route::post('/rewards/checkin', [AccountController::class, 'checkin'])->name('rewards.checkin');
        Route::post('/rewards/tasks/{task}/complete', [AccountController::class, 'completeTask'])->name('rewards.task.complete');
        Route::get('/invite', [AccountController::class, 'invite'])->name('invite');
        Route::get('/history', [AccountController::class, 'history'])->name('history');
        Route::get('/support-tickets', [AccountController::class, 'supportTickets'])->name('support-tickets');
        Route::post('/support-tickets', [AccountController::class, 'storeTicket'])->name('support-tickets.store');
        Route::get('/support-tickets/{ticket}', [AccountController::class, 'showTicket'])->name('support-tickets.show');
        Route::post('/support-tickets/{ticket}/reply', [AccountController::class, 'replyTicket'])->name('support-tickets.reply');
        Route::post('/support-tickets/{ticket}/close', [AccountController::class, 'closeTicket'])->name('support-tickets.close');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/notifications', [DashboardController::class, 'notifications'])->name('admin.notifications');
        Route::post('/notifications/{id}/read', [DashboardController::class, 'readNotification'])->name('admin.notifications.read');
        Route::post('/notifications/read-all', [DashboardController::class, 'readAllNotifications'])->name('admin.notifications.read-all');
        Route::delete('/notifications/{id}', [DashboardController::class, 'destroyNotification'])->name('admin.notifications.destroy');
        Route::get('/profile', [DashboardController::class, 'profile'])->name('admin.profile');
        Route::match(['post', 'patch'], '/profile', [DashboardController::class, 'updateProfile'])->name('admin.profile.update');
        Route::match(['post', 'put'], '/profile/password', [DashboardController::class, 'updatePassword'])->name('admin.profile.password');
        Route::get('/activity-logs', [DashboardController::class, 'activityLogs'])->name('admin.activity-logs');
        Route::get('/system-status', [DashboardController::class, 'systemStatus'])->name('admin.system-status');
        Route::get('/global-search', [DashboardController::class, 'globalSearch'])->name('admin.global-search');

        // Series
        Route::get('/series', [SeriesController::class, 'index'])->name('admin.series.index');
        Route::get('/series/create', [SeriesController::class, 'create'])->name('admin.series.create');
        Route::post('/series', [SeriesController::class, 'store'])->name('admin.series.store');
        Route::post('/series/bulk-delete', [SeriesController::class, 'bulkDelete'])->name('admin.series.bulk-delete');
        Route::get('/series/search-tmdb', [SeriesController::class, 'searchTmdb'])->name('admin.series.tmdb.search');
        Route::post('/series/import-tmdb', [SeriesController::class, 'importTmdb'])->name('admin.series.tmdb.import');
        Route::post('/series/generate-ai', [SeriesController::class, 'generateAi'])->name('admin.series.generate-ai');
        Route::get('/series/{series}', [SeriesController::class, 'show'])->name('admin.series.show');
        Route::get('/series/{series}/edit', [SeriesController::class, 'edit'])->name('admin.series.edit');
        Route::put('/series/{series}', [SeriesController::class, 'update'])->name('admin.series.update');
        Route::delete('/series/{series}', [SeriesController::class, 'destroy'])->name('admin.series.destroy');
        Route::get('/series/{series}/episodes', [SeriesController::class, 'episodes'])->name('admin.series.episodes');
        Route::get('/series/{series}/episodes/create', [SeriesController::class, 'episodeCreate'])->name('admin.series.episodes.create');
        Route::post('/series/{series}/episodes', [SeriesController::class, 'episodeStore'])->name('admin.series.episodes.store');
        Route::get('/series/{series}/episodes/bulk', [SeriesController::class, 'episodeBulk'])->name('admin.series.episodes.bulk');
        Route::post('/series/{series}/episodes/bulk-store', [SeriesController::class, 'episodeBulkStore'])->name('admin.series.episodes.bulk-store');
        Route::post('/series/{series}/episodes/import', [SeriesController::class, 'importEpisodes'])->name('admin.series.episodes.import');
        Route::post('/series/{series}/episodes/bulk-destroy', [SeriesController::class, 'episodesBulkDestroy'])->name('admin.series.episodes.bulk-destroy');
        Route::get('/series/{series}/episodes/{episode}/edit', [SeriesController::class, 'episodeEdit'])->name('admin.series.episodes.edit');
        Route::put('/series/{series}/episodes/{episode}', [SeriesController::class, 'episodeUpdate'])->name('admin.series.episodes.update');
        Route::delete('/series/{series}/episodes/{episode}', [SeriesController::class, 'episodeDestroy'])->name('admin.series.episodes.destroy');
        Route::get('/media/folders/{folder}/scan', [SeriesController::class, 'scanFolder'])->name('admin.media.folders.scan');


        // Users
        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('/users/export', [UserController::class, 'export'])->name('admin.users.export');
        Route::get('/users/create', [UserController::class, 'create'])->name('admin.users.create');
        Route::post('/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::post('/users/bulk-action', [UserController::class, 'bulkAction'])->name('admin.users.bulk-action');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('admin.users.show');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::post('/users/{user}/toggle-ban', [UserController::class, 'toggleBan'])->name('admin.users.toggle-ban');
        Route::post('/users/{user}/grant-vip', [UserController::class, 'grantVip'])->name('admin.users.vip.grant');
        Route::post('/users/{user}/revoke-vip', [UserController::class, 'revokeVip'])->name('admin.users.vip.revoke');


        // Roles
        Route::get('/roles', [RoleController::class, 'index'])->name('admin.roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('admin.roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('admin.roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('admin.roles.destroy');


        // Media
        Route::get('/media', [MediaController::class, 'index'])->name('admin.media.index');
        Route::post('/media', [MediaController::class, 'upload'])->name('admin.media.upload');
        Route::post('/media/bulk', [MediaController::class, 'bulkUpload'])->name('admin.media.bulk-upload');
        Route::post('/media/bulk-destroy', [MediaController::class, 'bulkDestroy'])->name('admin.media.bulk-destroy');
        Route::post('/media/folders', [MediaController::class, 'storeFolder'])->name('admin.media.folders.store');
        Route::put('/media/folders/{folder}', [MediaController::class, 'updateFolder'])->name('admin.media.folders.update');
        Route::delete('/media/folders/{folder}', [MediaController::class, 'destroyFolder'])->name('admin.media.folders.destroy');
        Route::put('/media/{file}', [MediaController::class, 'updateFile'])->name('admin.media.files.update');
        Route::delete('/media/{file}', [MediaController::class, 'destroyFile'])->name('admin.media.files.destroy');


        // Support tickets
        Route::get('/admin/support-tickets', [SupportTicketController::class, 'index'])->name('admin.support-tickets.index');
        Route::get('/admin/support-tickets/{ticket}', [SupportTicketController::class, 'show'])->name('admin.support-tickets.show');
        Route::post('/admin/support-tickets/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('admin.support-tickets.reply');
        Route::post('/admin/support-tickets/{ticket}/close', [SupportTicketController::class, 'close'])->name('admin.support-tickets.close');


        // Push notifications
        Route::get('/settings/push-notifications', [PushNotificationController::class, 'index'])->name('admin.push.index');
        Route::post('/settings/push-notifications', [PushNotificationController::class, 'store'])->name('admin.push.store');
        Route::post('/settings/push-notifications/smart', [PushNotificationController::class, 'updateSmart'])->name('admin.push.smart');
        Route::post('/settings/push-notifications/web', [PushNotificationController::class, 'sendWeb'])->name('admin.push.web');
        Route::delete('/settings/push-notifications/{notification}', [PushNotificationController::class, 'destroy'])->name('admin.push.destroy');


        // Episode reports
        Route::get('/settings/episode-reports', [EpisodeReportController::class, 'index'])->name('admin.reports.index');
        Route::put('/settings/episode-reports/{report}', [EpisodeReportController::class, 'update'])->name('admin.reports.update');


        // Analytics
        Route::get('/analytics/series', [AnalyticsController::class, 'index'])->name('admin.analytics.index');
        Route::get('/analytics/series/export', [AnalyticsController::class, 'export'])->name('admin.analytics.export');


        // Payments & monetization
        Route::get('/payments/settings', [PaymentController::class, 'settings'])->name('admin.payments.settings');
        Route::put('/payments/settings', [PaymentController::class, 'updateSettings'])->name('admin.payments.settings.update');
        Route::get('/payments/ad-placements', [PaymentController::class, 'adPlacements'])->name('admin.payments.ad-placements');
        Route::put('/payments/ad-placements', [PaymentController::class, 'updateAdPlacements'])->name('admin.payments.ad-placements.update');
        Route::get('/payments/rewards', [PaymentController::class, 'rewards'])->name('admin.payments.rewards');
        Route::put('/payments/rewards/settings', [PaymentController::class, 'updateRewards'])->name('admin.payments.rewards.settings');
        Route::post('/payments/rewards/tasks', [PaymentController::class, 'storeTask'])->name('admin.payments.rewards.tasks.store');
        Route::put('/payments/rewards/tasks/{task}', [PaymentController::class, 'updateTask'])->name('admin.payments.rewards.tasks.update');
        Route::delete('/payments/rewards/tasks/{task}', [PaymentController::class, 'destroyTask'])->name('admin.payments.rewards.tasks.destroy');
        Route::get('/payments/referrals', [PaymentController::class, 'referrals'])->name('admin.payments.referrals');
        Route::put('/payments/referrals', [PaymentController::class, 'updateReferrals'])->name('admin.payments.referrals.update');
        Route::get('/payments/gateways', [PaymentController::class, 'gateways'])->name('admin.payments.gateways');
        Route::post('/payments/gateways/env', [PaymentController::class, 'updateGatewayEnv'])->name('admin.payments.gateways.env');
        Route::post('/payments/gateways/paystack/currency-check', [PaymentController::class, 'checkPaystackCurrency'])->name('admin.payments.gateways.paystack.check');
        Route::post('/payments/gateways/paystack/currency-apply', [PaymentController::class, 'applyPaystackCurrency'])->name('admin.payments.gateways.paystack.apply');
        Route::get('/payments/coin-packages', [PaymentController::class, 'coinPackages'])->name('admin.payments.coin-packages');
        Route::post('/payments/coin-packages', [PaymentController::class, 'storeCoinPackage'])->name('admin.payments.coin-packages.store');
        Route::put('/payments/coin-packages/{package}', [PaymentController::class, 'updateCoinPackage'])->name('admin.payments.coin-packages.update');
        Route::delete('/payments/coin-packages/{package}', [PaymentController::class, 'destroyCoinPackage'])->name('admin.payments.coin-packages.destroy');
        Route::get('/payments/membership-packages', [PaymentController::class, 'membershipPackages'])->name('admin.payments.membership-packages');
        Route::post('/payments/membership-packages', [PaymentController::class, 'storeMembershipPackage'])->name('admin.payments.membership-packages.store');
        Route::put('/payments/membership-packages/{package}', [PaymentController::class, 'updateMembershipPackage'])->name('admin.payments.membership-packages.update');
        Route::delete('/payments/membership-packages/{package}', [PaymentController::class, 'destroyMembershipPackage'])->name('admin.payments.membership-packages.destroy');
        Route::get('/payments/sponsorships', [PaymentController::class, 'sponsorships'])->name('admin.payments.sponsorships');
        Route::put('/payments/sponsorships/settings', [PaymentController::class, 'updateSponsorshipSettings'])->name('admin.payments.sponsorships.settings');
        Route::put('/payments/sponsorships/{booking}', [PaymentController::class, 'updateSponsorship'])->name('admin.payments.sponsorships.update');
        Route::get('/payments/orders', [PaymentController::class, 'orders'])->name('admin.payments.orders');
        Route::get('/payments/orders/{transaction}', [PaymentController::class, 'showOrder'])->name('admin.payments.orders.show');
        Route::put('/payments/orders/{transaction}', [PaymentController::class, 'updateOrder'])->name('admin.payments.orders.update');
        Route::delete('/payments/orders/{transaction}', [PaymentController::class, 'destroyOrder'])->name('admin.payments.orders.destroy');
        Route::get('/payments/orders/{transaction}/invoice', [PaymentController::class, 'orderInvoice'])->name('admin.payments.orders.invoice');


        // Settings
        Route::get('/settings', [SettingsController::class, 'index'])->name('admin.settings.index');
        Route::put('/settings/general', [SettingsController::class, 'updateGeneral'])->name('admin.settings.general');
        Route::put('/settings/seo', [SettingsController::class, 'updateSeo'])->name('admin.settings.seo');
        Route::put('/settings/authentication', [SettingsController::class, 'updateAuthentication'])->name('admin.settings.authentication');
        Route::put('/settings/social', [SettingsController::class, 'updateSocial'])->name('admin.settings.social');
        Route::put('/settings/smtp', [SettingsController::class, 'updateSmtp'])->name('admin.settings.smtp');
        Route::post('/settings/smtp/test', [SettingsController::class, 'smtpTest'])->name('admin.settings.smtp.test');
        Route::put('/settings/firebase', [SettingsController::class, 'updateFirebase'])->name('admin.settings.firebase');
        Route::put('/settings/ads', [SettingsController::class, 'updateAds'])->name('admin.settings.ads');
        Route::put('/settings/ai', [SettingsController::class, 'updateAi'])->name('admin.settings.ai');
        Route::put('/settings/pwa', [SettingsController::class, 'updatePwa'])->name('admin.settings.pwa');
        Route::post('/settings/pwa/regenerate-vapid', [SettingsController::class, 'regenerateVapid'])->name('admin.settings.pwa.vapid');
        Route::post('/settings/ads/test-vast', [SettingsController::class, 'testVast'])->name('admin.settings.ads.testvast');
        Route::get('/settings/mobile', [SettingsController::class, 'mobile'])->name('admin.settings.mobile');
        Route::put('/settings/mobile/{platform}', [SettingsController::class, 'updateMobile'])->name('admin.settings.mobile.update');
        Route::get('/settings/backup', [SettingsController::class, 'backup'])->name('admin.settings.backup');
        Route::post('/settings/backup/test', [SettingsController::class, 'testDatabase'])->name('admin.settings.backup.test');
        Route::post('/settings/backup/export', [SettingsController::class, 'exportBackup'])->name('admin.settings.backup.export');
        Route::post('/settings/backup/import', [SettingsController::class, 'importBackup'])->name('admin.settings.backup.import');
        Route::get('/settings/storage', [SettingsController::class, 'storage'])->name('admin.settings.storage');
        Route::post('/settings/storage', [SettingsController::class, 'updateStorage'])->name('admin.settings.storage.update');
        Route::post('/settings/storage/test', [SettingsController::class, 'testStorage'])->name('admin.settings.storage.test');

        // Languages
        Route::get('/settings/languages', [LanguageController::class, 'index'])->name('admin.languages.index');
        Route::post('/settings/languages', [LanguageController::class, 'store'])->name('admin.languages.store');
        Route::post('/settings/languages/translations/add-key', [LanguageController::class, 'addKey'])->name('admin.languages.translations.add-key');
        Route::post('/settings/languages/translations/delete-key', [LanguageController::class, 'deleteKey'])->name('admin.languages.translations.delete-key');
        Route::get('/settings/languages/{language}/translations', [LanguageController::class, 'translations'])->name('admin.languages.translations');
        Route::post('/settings/languages/{language}/translations', [LanguageController::class, 'saveTranslations'])->name('admin.languages.translations.save');
        Route::post('/settings/languages/{language}/toggle-active', [LanguageController::class, 'toggleActive'])->name('admin.languages.toggle-active');
        Route::post('/settings/languages/{language}/set-default', [LanguageController::class, 'setDefault'])->name('admin.languages.set-default');
        Route::put('/settings/languages/{language}', [LanguageController::class, 'update'])->name('admin.languages.update');
        Route::delete('/settings/languages/{language}', [LanguageController::class, 'destroy'])->name('admin.languages.destroy');

        // Categories
        Route::get('/categories', [CategoryController::class, 'index'])->name('admin.categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('admin.categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('admin.categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('admin.categories.destroy');

        // Pages
        Route::get('/pages', [PageController::class, 'index'])->name('admin.pages.index');
        Route::get('/pages/create', [PageController::class, 'create'])->name('admin.pages.create');
        Route::post('/pages', [PageController::class, 'store'])->name('admin.pages.store');
        Route::get('/pages/{page}', [PageController::class, 'show'])->name('admin.pages.show');
        Route::get('/pages/{page}/edit', [PageController::class, 'edit'])->name('admin.pages.edit');
        Route::put('/pages/{page}', [PageController::class, 'update'])->name('admin.pages.update');
        Route::delete('/pages/{page}', [PageController::class, 'destroy'])->name('admin.pages.destroy');
    });

    });
});
