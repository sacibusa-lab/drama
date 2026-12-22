<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\AppPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InboxController extends ApiController
{
    public function index(Request $request)
    {
        $user = $request->user();
        $paginator = DB::table('notifications')
            ->where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        $paginator->setCollection($paginator->getCollection()->map(fn ($row) => $this->present($row)));

        return $this->ok($paginator);
    }

    public function unreadCount(Request $request)
    {
        $count = DB::table('notifications')
            ->where('notifiable_type', get_class($request->user()))
            ->where('notifiable_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return $this->ok(['count' => $count]);
    }

    public function readAll(Request $request)
    {
        DB::table('notifications')
            ->where('notifiable_type', get_class($request->user()))
            ->where('notifiable_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return $this->ok();
    }

    public function read(Request $request, string $id)
    {
        $user = $request->user();
        DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return $this->ok();
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->user();
        DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->delete();

        return $this->ok();
    }

    public function notificationSettings(Request $request)
    {
        return $this->ok($this->settingsFor($request->user()));
    }

    public function updateNotificationSettings(Request $request)
    {
        $data = $request->validate([
            'new_episode' => ['nullable', 'boolean'],
            'continue_watching' => ['nullable', 'boolean'],
            'vip_expiry' => ['nullable', 'boolean'],
        ]);
        $user = $request->user();
        $settings = $this->settingsFor($user);
        foreach (['new_episode', 'continue_watching', 'vip_expiry'] as $key) {
            if ($request->has($key)) {
                $settings[$key] = (bool) $data[$key];
            }
        }
        $user->notification_settings = $settings;
        $user->save();

        return $this->ok($settings);
    }

    private function settingsFor($user): array
    {
        $saved = is_array($user->notification_settings) ? $user->notification_settings : [];

        return [
            'new_episode' => (bool) ($saved['new_episode'] ?? true),
            'continue_watching' => (bool) ($saved['continue_watching'] ?? true),
            'vip_expiry' => (bool) ($saved['vip_expiry'] ?? true),
        ];
    }

    private function present($row): array
    {
        $data = json_decode((string) $row->data, true);
        $data = is_array($data) ? $data : [];

        return [
            'id' => $row->id,
            'title' => (string) ($data['title'] ?? ''),
            'body' => (string) ($data['body'] ?? ($data['message'] ?? '')),
            'image_url' => (string) ($data['image_url'] ?? ''),
            'action_url' => (string) ($data['action_url'] ?? ''),
            'read_at' => AppPresenter::iso($row->read_at),
            'created_at' => AppPresenter::iso($row->created_at),
        ];
    }
}
