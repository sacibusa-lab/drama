<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Admin sections mapped to the permission they require. A string applies to every method,
     * an array maps the HTTP verb (with a "default" fallback).
     */
    private const PATH_PERMISSIONS = [
        'admin/support-tickets' => ['GET' => 'view_support_tickets', 'default' => 'reply_support_tickets'],
        'settings/mobile' => 'manage_app',
        'settings/push-notifications' => 'manage_app',
        'settings' => 'manage_settings',
        'users' => ['GET' => 'view_users', 'POST' => 'create_users', 'PUT' => 'edit_users', 'PATCH' => 'edit_users', 'DELETE' => 'delete_users'],
        'roles' => 'manage_roles',
        'categories' => 'manage_categories',
        'series' => 'manage_series',
        'episodes' => 'manage_episodes',
        'media' => 'manage_media',
        'activity-logs' => 'view_logs',
        'payments' => 'manage_payments',
        'pages' => 'manage_settings',
        'translations' => 'manage_settings',
        'languages' => 'manage_settings',
        'backup' => 'manage_settings',
        'storage' => 'manage_settings',
        'analytics' => 'manage_series',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden'], 403);
            }

            return response()->view('errors.403', [], 403);
        }

        $permission = self::requiredPermission($request);
        if ($permission !== null && ! $user->hasPermission($permission)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You do not have permission to access this section.'], 403);
            }

            return response()->view('errors.403', [], 403);
        }

        return $next($request);
    }

    public static function requiredPermission(Request $request): ?string
    {
        $path = trim($request->path(), '/');
        $method = strtoupper($request->method());

        foreach (self::PATH_PERMISSIONS as $prefix => $rule) {
            if ($path !== $prefix && ! str_starts_with($path, $prefix.'/')) {
                continue;
            }
            if (is_array($rule)) {
                if ($prefix === 'users' && str_contains($path, 'bulk-delete')) {
                    $method = 'DELETE';
                }

                return $rule[$method] ?? $rule['default'] ?? null;
            }

            return $rule;
        }

        return null;
    }
}
