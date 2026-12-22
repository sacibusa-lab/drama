<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $items = $user->notifications()->latest()->take(50)->get()->map(fn ($n) => [
            'id' => $n->id,
            'title' => $n->data['title'] ?? null,
            'body' => $n->data['body'] ?? null,
            'image_url' => $n->data['image_url'] ?? null,
            'action_url' => $n->data['action_url'] ?? null,
            'is_read' => $n->read_at !== null,
            'created_at' => $n->created_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'status' => true,
            'data' => $items,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $id)
    {
        $user = $request->user();
        $notification = $user->notifications()->where('id', $id)->first();
        if (! $notification) {
            return response()->json(['status' => false, 'message' => 'Notification not found.'], 404);
        }
        $notification->markAsRead();
        return response()->json(['status' => true, 'unread_count' => $user->unreadNotifications()->count()]);
    }

    public function readAll(Request $request)
    {
        $user = $request->user();
        $user->unreadNotifications->markAsRead();
        return response()->json(['status' => true, 'unread_count' => 0]);
    }

    public function registerDevice(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'fcm_token' => ['required', 'string', 'max:255'],
            'platform' => ['required', 'string', 'in:android,ios,web'],
            'device' => ['nullable', 'string', 'max:120'],
            'name' => ['nullable', 'string', 'max:120'],
            'app_version' => ['nullable', 'string', 'max:40'],
        ]);

        $user->forceFill(['fcm_token' => $data['fcm_token']])->save();
        Device::updateOrCreate(
            ['user_id' => $user->id, 'device' => $data['device'] ?? $data['fcm_token']],
            [
                'platform' => $data['platform'],
                'name' => $data['name'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'last_seen_at' => now(),
            ]
        );

        return response()->json(['status' => true, 'message' => 'Device registered for push notifications.']);
    }
}
