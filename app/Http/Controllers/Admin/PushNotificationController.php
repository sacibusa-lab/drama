<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use App\Models\WebPushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\Request;

class PushNotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = PushNotification::with('user')->orderByDesc('sent_at')->orderByDesc('id')->paginate(10);
        $users = User::orderBy('name')->get(['id', 'name', 'email', 'fcm_token'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => mask_email($u->email),
                'fcm_token' => $u->fcm_token,
            ])->values()->all();
        $smart = [
            'new_episode' => (bool) setting('smart_notif_new_episodes', '1'),
            'continue_watching' => (bool) setting('smart_notif_continue_watching', '1'),
            'vip_expiry' => (bool) setting('smart_notif_vip_expiring', '1'),
        ];
        $webPush = app(WebPushService::class);
        $webSubscribers = WebPushSubscription::count();
        $webPushReady = $webPush->ready();
        return view('admin.settings.push-notifications', compact('notifications', 'users', 'smart', 'webSubscribers', 'webPushReady'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'target_type' => ['required', 'in:all,web,mobile,specific_user,specific'],
            'target_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:3000'],
            'image_url' => ['nullable', 'url', 'max:2000'],
            'action_url' => ['nullable', 'url', 'max:2000'],
        ]);
        $isSpecific = in_array($data['target_type'], ['specific_user', 'specific'], true);
        if ($isSpecific && empty($data['target_user_id'])) {
            return back()->withInput()->with('error', 'Please select a user recipient for specific device targeting.');
        }
        $audience = match ($data['target_type']) {
            'web' => 'Web Only',
            'mobile' => 'Mobile Only',
            'specific_user', 'specific' => 'Specific User',
            default => 'All Users',
        };
        $notification = PushNotification::create([
            'title' => $data['title'],
            'body' => $data['message'],
            'image_url' => $data['image_url'] ?? null,
            'action_url' => $data['action_url'] ?? null,
            'audience' => $audience,
            'user_id' => $isSpecific ? (int) $data['target_user_id'] : null,
            'status' => 'Dispatched',
            'sent_at' => now(),
        ]);
        log_activity('create', 'Sent push notification: ' . $notification->title, $request->user());
        return back()->with('success', 'Push notification dispatched.');
    }

    public function sendWeb(Request $request, WebPushService $webPush)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:500'],
            'url' => ['nullable', 'string', 'max:500'],
        ]);
        if (! $webPush->hasLibrary()) {
            return back()->with('error', 'Web push is unavailable: the minishlink/web-push package is missing on this server. Run "composer install --no-dev" to install it.');
        }
        if (! $webPush->ready()) {
            return back()->with('error', 'Enable web push notifications and save the VAPID keys first (Settings -> Web App).');
        }
        if (WebPushSubscription::count() === 0) {
            return back()->with('error', 'No web push subscribers yet. Visitors must enable notifications on the site first.');
        }

        $url = trim((string) ($data['url'] ?? '')) ?: '/';
        if (! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
            $url = '/'.ltrim($url, '/');
        }

        $result = $webPush->sendToAll([
            'title' => $data['title'],
            'body' => $data['message'],
            'url' => $url,
            'icon' => asset('pwa/icon-192.png'),
        ]);

        PushNotification::create([
            'title' => $data['title'],
            'body' => $data['message'],
            'action_url' => $url,
            'audience' => 'Web Push',
            'status' => 'Dispatched',
            'sent_at' => now(),
        ]);
        log_activity('create', 'Sent web push notification: '.$data['title'], $request->user());

        $summary = "Web push sent to {$result['sent']} subscriber(s)";
        if ($result['removed'] > 0) {
            $summary .= ", {$result['removed']} expired subscription(s) removed";
        }
        if ($result['failed'] > 0) {
            $summary .= ", {$result['failed']} failed";
            if (! empty($result['reason'])) {
                $summary .= ' ('.mb_substr((string) $result['reason'], 0, 160).')';
            }
        }

        return back()->with($result['sent'] > 0 ? 'success' : 'error', $summary.'.');
    }

    public function updateSmart(Request $request)
    {
        $request->validate([
            'new_episode' => ['nullable'],
            'continue_watching' => ['nullable'],
            'vip_expiry' => ['nullable'],
        ]);
        setting_put('smart_notif_new_episodes', $request->boolean('new_episode') ? '1' : '0');
        setting_put('smart_notif_continue_watching', $request->boolean('continue_watching') ? '1' : '0');
        setting_put('smart_notif_vip_expiring', $request->boolean('vip_expiry') ? '1' : '0');
        log_activity('update', 'Updated smart notification settings.', $request->user());
        return back()->with('success', 'Smart notification settings saved.');
    }

    public function destroy(Request $request, PushNotification $notification)
    {
        $notification->delete();
        log_activity('delete', 'Deleted push notification log entry.', $request->user());
        return back()->with('success', 'Notification deleted.');
    }
}
