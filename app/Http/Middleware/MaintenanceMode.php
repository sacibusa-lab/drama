<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class MaintenanceMode {
    public function handle(Request $request, Closure $next): Response {
        if (setting_bool('maintenance_mode') && !$request->user()?->isAdmin()) {
            return response()->view('errors.maintenance', [], 503);
        }
        return $next($request);
    }
}
