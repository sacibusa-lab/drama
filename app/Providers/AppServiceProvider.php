<?php

namespace App\Providers;

use App\Models\Language;
use App\Models\StaticPage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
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
}
