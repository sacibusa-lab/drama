<?php

namespace App\Http\Controllers;

use App\Models\WebPushSubscription;
use Illuminate\Http\Request;

class WebPushController extends Controller
{
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:1500'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'max:20'],
        ]);

        $endpoint = trim($data['endpoint']);
        if (! str_starts_with($endpoint, 'https://')) {
            return response()->json(['status' => false, 'message' => 'Invalid subscription endpoint.'], 422);
        }

        WebPushSubscription::updateOrCreate(
            ['endpoint_hash' => WebPushSubscription::hashEndpoint($endpoint)],
            [
                'user_id' => $request->user()?->id,
                'endpoint' => $endpoint,
                'p256dh' => $data['keys']['p256dh'],
                'auth' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'last_seen_at' => now(),
            ]
        );

        return response()->json(['status' => true, 'message' => 'Subscribed.']);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:1500']]);
        WebPushSubscription::where('endpoint_hash', WebPushSubscription::hashEndpoint($data['endpoint']))->delete();

        return response()->json(['status' => true, 'message' => 'Unsubscribed.']);
    }
}
