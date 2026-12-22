<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    protected function ok($data = null, ?string $message = null): JsonResponse
    {
        $payload = ['status' => true];
        if ($message !== null) {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }
        return response()->json($payload);
    }

    protected function fail(string $message, int $status = 422, array $extra = []): JsonResponse
    {
        return response()->json(array_merge(['status' => false, 'message' => $message], $extra), $status);
    }

    protected function platform(Request $request): string
    {
        return (string) ($request->attributes->get('app_platform') ?: $request->query('platform', 'android'));
    }

    protected function verifiedOrFail($user)
    {
        if (! $user || ! $user->email_verified_at) {
            return $this->fail('Email verification required.', 403);
        }
        return null;
    }

    protected function perPlatform(string $key, $default = null)
    {
        $platform = $this->platform(request());
        return setting($platform.'_'.$key, setting($key, $default));
    }
}
