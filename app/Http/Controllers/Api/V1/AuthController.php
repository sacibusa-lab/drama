<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Referral;
use App\Models\User;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6'],
            'referral_code' => ['nullable', 'string', 'max:40'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $prefix = setting('username_prefix', 'Drama');
        do {
            $uid = 'DR-' . strtoupper(Str::random(6));
        } while (User::where('uid', $uid)->exists());
        do {
            $username = $prefix . '_' . random_int(10000, 99999);
        } while (User::where('username', $username)->exists());

        $inviter = null;
        if (! empty($data['referral_code'])) {
            $inviter = User::where('referral_code', $data['referral_code'])->orWhere('uid', $data['referral_code'])->first();
        }

        $welcome = (int) setting('welcome_bonus_coins', 10);
        $inviteeCoins = $inviter ? (int) setting('invite_invitee_coins', 30) : 0;

        $user = DB::transaction(function () use ($data, $uid, $username, $inviter, $welcome, $inviteeCoins) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $username,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'uid' => $uid,
                'role' => 'user',
                'coins' => $welcome + $inviteeCoins,
                'referral_code' => $uid,
                'referred_by' => $inviter?->id,
                'provider' => 'email',
                'signup_source' => 'App',
                'email_verified_at' => now(),
            ]);

            if ($inviter && $inviter->id !== $user->id) {
                $inviterCoins = (int) setting('invite_inviter_coins', 50);
                Referral::create([
                    'inviter_id' => $inviter->id,
                    'invitee_id' => $user->id,
                    'code' => $inviter->referral_code ?: $inviter->uid,
                    'inviter_coins' => $inviterCoins,
                    'invitee_coins' => $inviteeCoins,
                ]);
                $inviter->increment('coins', $inviterCoins);
            }

            return $user;
        });

        log_activity('register', 'New user registered: ' . $user->name . ' (' . $user->uid . ')', $user);

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required_without:phone', 'nullable', 'string'],
            'phone' => ['required_without:email', 'nullable', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = null;
        if (! empty($data['email'])) {
            $user = User::where('email', $data['email'])->orWhere('username', $data['email'])->orWhere('uid', $data['email'])->first();
        } elseif (! empty($data['phone'])) {
            $user = User::where('phone', $data['phone'])->first();
        }

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['status' => false, 'message' => 'These credentials do not match our records.'], 422);
        }
        if ($user->is_banned) {
            return response()->json(['status' => false, 'message' => 'Your account has been suspended. Please contact support.'], 403);
        }

        $user->forceFill(['last_seen_at' => now()])->save();
        log_activity('login', 'User logged in from the mobile app.', $user);

        return $this->tokenResponse($user, $data['device_name'] ?? 'mobile');
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();
        if ($user) log_activity('logout', 'User logged out.', $user);
        return response()->json(['status' => true, 'message' => 'Logged out successfully.']);
    }

    public function me(Request $request)
    {
        return response()->json(['status' => true, 'user' => ApiPresenter::user($request->user())]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30', 'unique:users,phone,' . $user->id],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        if (! empty($data['email']) && $data['email'] !== $user->email) {
            $data['email_verified_at'] = now();
        }
        $user->update($data);
        return response()->json(['status' => true, 'message' => 'Profile updated successfully.', 'user' => ApiPresenter::user($user->fresh())]);
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['status' => false, 'message' => 'We could not find an account with that email address.'], 404);
        }
        $code = (string) random_int(100000, 999999);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($code), 'created_at' => now()]
        );
        try {
            Mail::raw("Your password reset code is: {$code}", function ($msg) use ($user) {
                $msg->to($user->email)->subject('Password Reset Code');
            });
        } catch (\Throwable $e) {
            // Mail is not configured – the code is still generated.
        }
        return response()->json(['status' => true, 'message' => 'We have sent a reset code to your email address.']);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ]);
        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (! $row || ! Hash::check($data['code'], $row->token)) {
            return response()->json(['status' => false, 'message' => 'The reset code is invalid or has expired.'], 422);
        }
        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return response()->json(['status' => false, 'message' => 'We could not find an account with that email address.'], 404);
        }
        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
        $user->tokens()->delete();
        return response()->json(['status' => true, 'message' => 'Your password has been reset. Please sign in again.']);
    }

    private function tokenResponse(User $user, string $deviceName)
    {
        $token = $user->createToken($deviceName ?: 'mobile')->plainTextToken;
        return response()->json([
            'status' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => ApiPresenter::user($user),
        ]);
    }
}
