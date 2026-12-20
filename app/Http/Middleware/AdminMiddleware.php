<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class AdminMiddleware {
    public function handle(Request $request, Closure $next): Response {
        $user = $request->user();
        if (!$user || !$user->isAdmin()) {
            if ($request->expectsJson()) return response()->json(['message' => 'Forbidden'], 403);
            return response()->view('errors.403', [], 403);
        }
        return $next($request);
    }
}
