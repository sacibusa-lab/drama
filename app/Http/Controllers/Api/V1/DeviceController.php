<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Device;
use App\Support\AppPresenter;
use Illuminate\Http\Request;

class DeviceController extends ApiController
{
    public function index(Request $request)
    {
        $items = Device::where('user_id', $request->user()->id)
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn (Device $device) => $this->present($device))
            ->values()
            ->all();

        return $this->ok(['items' => $items]);
    }

    public function destroy(Request $request, $device)
    {
        Device::where('user_id', $request->user()->id)->where('id', $device)->delete();

        return $this->ok();
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'device_uid' => ['required', 'string', 'max:190'],
            'platform' => ['required', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:120'],
            'model' => ['nullable', 'string', 'max:120'],
            'device_name' => ['nullable', 'string', 'max:190'],
            'os_version' => ['nullable', 'string', 'max:60'],
            'system_name' => ['nullable', 'string', 'max:60'],
            'app_version' => ['nullable', 'string', 'max:40'],
            'app_build' => ['nullable', 'string', 'max:40'],
            'is_physical_device' => ['nullable', 'boolean'],
            'login_method' => ['nullable', 'string', 'max:60'],
        ]);
        $user = $request->user();

        $device = Device::where('user_id', $user->id)->where('device_uid', $data['device_uid'])->first();
        if (! $device) {
            $device = new Device(['user_id' => $user->id, 'device_uid' => $data['device_uid']]);
        }
        $device->fill([
            'platform' => $data['platform'],
            'brand' => $data['brand'] ?? $device->brand,
            'model' => $data['model'] ?? $device->model,
            'device_name' => $data['device_name'] ?? $device->device_name,
            'os_version' => $data['os_version'] ?? $device->os_version,
            'system_name' => $data['system_name'] ?? $device->system_name,
            'app_version' => $data['app_version'] ?? $device->app_version,
            'app_build' => $data['app_build'] ?? $device->app_build,
            'is_physical_device' => $data['is_physical_device'] ?? $device->is_physical_device ?? true,
            'login_method' => $data['login_method'] ?? $device->login_method ?? 'Email',
            'ip_address' => $request->ip(),
            'last_seen_at' => now(),
        ]);
        $device->save();

        $user->last_seen_at = now();
        $user->save();

        return $this->ok(['id' => $device->id, 'ok' => true]);
    }

    public function pushToken(Request $request)
    {
        $data = $request->validate([
            'fcm_token' => ['required', 'string', 'max:500'],
            'platform' => ['required', 'string', 'max:20'],
            'device_uid' => ['nullable', 'string', 'max:190'],
        ]);
        $user = $request->user();
        $user->fcm_token = $data['fcm_token'];
        $user->save();

        if (! empty($data['device_uid'])) {
            Device::where('user_id', $user->id)
                ->where('device_uid', $data['device_uid'])
                ->update(['last_seen_at' => now()]);
        }

        return $this->ok(['ok' => true]);
    }

    public function logoutAll(Request $request)
    {
        $user = $request->user();
        $current = $user->currentAccessToken();
        if ($current && method_exists($current, 'delete')) {
            $user->tokens()->where('id', '!=', $current->id)->delete();
        }
        Device::where('user_id', $user->id)->delete();

        return $this->ok(['ok' => true], 'All other devices were signed out');
    }

    private function present(Device $device): array
    {
        return [
            'id' => $device->id,
            'device_uid' => $device->device_uid,
            'platform' => $device->platform,
            'ip_address' => $device->ip_address,
            'login_method' => $device->login_method,
            'brand' => $device->brand,
            'model' => $device->model,
            'device_name' => $device->device_name ?: $device->name,
            'os_version' => $device->os_version,
            'system_name' => $device->system_name,
            'app_version' => $device->app_version,
            'app_build' => $device->app_build,
            'is_physical_device' => (bool) $device->is_physical_device,
            'last_seen_at' => AppPresenter::iso($device->last_seen_at),
            'created_at' => AppPresenter::iso($device->created_at),
        ];
    }
}
