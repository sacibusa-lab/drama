<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /api/v1 the same way the original app does: every request must carry a
 * valid X-App-Key header and a platform (X-App-Platform header or ?platform=).
 */
class AppApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $keys = array_values(array_filter(array_map('trim', explode(',', (string) config('services.app_api.keys', '')))));
        $key = (string) $request->header('X-App-Key', '');
        if ($key === '' || ! in_array($key, $keys, true)) {
            return response()->json(['success' => false, 'message' => 'API Access Key is required.'], 401);
        }

        $platform = strtolower((string) ($request->header('X-App-Platform') ?: $request->query('platform', '')));
        if (! in_array($platform, ['android', 'ios'], true)) {
            return response()->json(['success' => false, 'message' => 'Invalid or missing platform. Must be "android" or "ios".'], 400);
        }

        $request->attributes->set('app_platform', $platform);
        $request->merge(['platform' => $platform]);

        return $next($request);
    }
}
