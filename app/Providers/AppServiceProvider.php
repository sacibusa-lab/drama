<?php

namespace App\Providers;

use App\Models\Language;
use App\Models\StaticPage;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimiting();

        View::composer(['layouts.public', 'layouts.admin', 'auth.*', 'public.*', 'user.*', 'admin.*'], function ($view) {
            static $languages = null;
            static $footerPages = null;
            if ($languages === null) {
                $order = ['en' => 0, 'zh' => 1, 'fr' => 2, 'hi' => 3, 'id' => 4, 'pt' => 5, 'ru' => 6, 'es' => 7, 'ar' => 8];
                $languages = Language::where('is_active', true)->get()->sortBy(fn ($l) => $order[$l->code] ?? 99)->values();
                $footerPages = StaticPage::where('is_active', true)->where('show_in_footer', true)->orderBy('id')->get();
            }
            $view->with('siteLanguages', $languages);
            $view->with('footerPages', $footerPages);
            $view->with('appName', setting('app_name', 'DrameReel'));
            $view->with('supportEmail', setting('support_email', 'support@mail.com'));
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(6)->by('2fa:'.($request->session()->get('login.2fa.user_id') ?? $request->ip()));
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip());
        });

        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
