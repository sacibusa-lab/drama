<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class SetLocale {
    public function handle(Request $request, Closure $next): Response {
        $locale = session('locale');
        if (!$locale) {
            $default = \App\Models\Language::where('is_default', true)->value('code') ?: 'en';
            $locale = $default;
        }
        app()->setLocale($locale);
        return $next($request);
    }
}
