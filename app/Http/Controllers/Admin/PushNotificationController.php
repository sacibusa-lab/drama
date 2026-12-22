<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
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
        return view('admin.settings.push-notifications', compact('notifications', 'users', 'smart'));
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
