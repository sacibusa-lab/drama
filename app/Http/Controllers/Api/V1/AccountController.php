<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\AppPresenter;
use Illuminate\Http\Request;

class AccountController extends ApiController
{
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        if (array_key_exists('email', $data) && strtolower((string) $data['email']) !== strtolower((string) $user->email)) {
            $user->email_verified_at = null;
        }
        $user->fill($data);
        $user->save();
        log_activity('update', 'Updated profile for '.$user->name.' ('.$user->uid.').', $user);

        return $this->ok([
            'user' => AppPresenter::user($user->fresh(), 'profile'),
        ], 'Profile updated successfully');
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate(['avatar' => ['required', 'image', 'max:4096']]);
        $user = $request->user();
        $file = $request->file('avatar');
        $name = 'avatar_'.$user->id.'_'.time().'.'.$file->getClientOriginalExtension();
        $dir = public_path('uploads/avatars');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file->move($dir, $name);
        $user->avatar = 'uploads/avatars/'.$name;
        $user->save();

        return $this->ok(['user' => AppPresenter::user($user->fresh(), 'profile')], 'Avatar updated successfully');
    }

    public function deleteAvatar(Request $request)
    {
        $user = $request->user();
        if ($user->avatar && ! str_starts_with((string) $user->avatar, 'http')) {
            $path = public_path($user->avatar);
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $user->avatar = null;
        $user->save();

        return $this->ok(['user' => AppPresenter::user($user->fresh(), 'profile')], 'Avatar removed successfully');
    }
}
