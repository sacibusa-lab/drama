<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Referral;
use App\Models\User;
use App\Support\AppPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends ApiController
{
    public function me(Request $request)
    {
        return $this->ok(['user' => AppPresenter::user($request->user())]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim((string) $data['email']);
        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->orWhere('phone', $login)
            ->orWhere('uid', strtoupper($login))
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->fail('Invalid email or password credentials', 401);
        }
        if ($user->is_banned || $user->status === 'banned') {
            return $this->fail('Your account has been suspended. Please contact support.', 403);
        }

        if ($user->two_factor_confirmed_at) {
            $challenge = Str::random(48);
            $user->pending_2fa_challenge = $challenge;
            $user->save();

            return response()->json([
                'status' => true,
                'message' => 'Two-factor authentication required',
                'data' => ['two_factor_required' => true, 'challenge_token' => $challenge],
            ]);
        }

        return $this->loginResponse($user, 'Logged in successfully');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'referral_code' => ['nullable', 'string', 'max:60'],
        ]);

        $prefix = (string) setting('username_prefix', 'Drama');
        $username = $prefix.'_'.random_int(10000, 99999);
        while (User::where('username', $username)->exists()) {
            $username = $prefix.'_'.random_int(10000, 99999);
        }
        $uid = 'DR-'.strtoupper(Str::random(6));
        while (User::where('uid', $uid)->exists()) {
            $uid = 'DR-'.strtoupper(Str::random(6));
        }

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->username = $username;
        $user->uid = $uid;
        $user->referral_code = $uid;
        $user->password = $data['password'];
        $user->coins = (int) setting('welcome_bonus_coins', 10);
        $user->provider = 'email';
        $user->signup_source = 'App';
        $user->status = 'active';
        $user->role = 'user';
        $user->save();

        if (! empty($data['referral_code'])) {
            $this->applyReferral($user, (string) $data['referral_code']);
        }

        $this->sendEmailOtp($user);

        return response()->json([
            'status' => true,
            'message' => 'Mobile user account created successfully',
            'data' => [
                'user' => AppPresenter::user($user->fresh(), 'auth'),
                'token' => $this->issueToken($user),
            ],
        ], 201);
    }

    public function google(Request $request)
    {
        $data = $request->validate(['id_token' => ['required', 'string']]);
        $payload = $this->decodeJwt((string) $data['id_token']);
        $email = $payload['email'] ?? null;
        if (! $email) {
            return $this->fail('Invalid Google token.', 422);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            $user = $this->createSocialUser($email, $payload['name'] ?? Str::before($email, '@'), 'google', $payload['sub'] ?? null);
        }
        if ($user->is_banned || $user->status === 'banned') {
            return $this->fail('Your account has been suspended. Please contact support.', 403);
        }

        return $this->loginResponse($user, 'Logged in successfully');
    }

    public function phone(Request $request)
    {
        $data = $request->validate(['firebase_id_token' => ['required', 'string']]);
        $payload = $this->decodeJwt((string) $data['firebase_id_token']);
        $phone = $payload['phone_number'] ?? null;
        if (! $phone) {
            return $this->fail('Invalid phone token.', 422);
        }

        $user = User::where('phone', $phone)->first();
        if (! $user) {
            $email = $phone.'@phone.local';
            $user = User::where('email', $email)->first()
                ?: $this->createSocialUser($email, $payload['name'] ?? 'User '.substr(preg_replace('/\D/', '', $phone), -4), 'phone', $payload['user_id'] ?? null, $phone);
        }
        if ($user->is_banned || $user->status === 'banned') {
            return $this->fail('Your account has been suspended. Please contact support.', 403);
        }

        return $this->loginResponse($user, 'Logged in successfully');
    }

    public function refresh(Request $request)
    {
        $user = $request->user();
        $current = $user->currentAccessToken();
        if ($current && method_exists($current, 'delete')) {
            $current->delete();
        }

        return $this->ok(['token' => $this->issueToken($user)]);
    }

    public function destroyAccount(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return $this->fail('Admin accounts cannot be deleted from the app.', 403);
        }
        log_activity('delete', 'Account deleted from the app.', $user);
        $user->tokens()->delete();
        $user->delete();

        return $this->ok(null, 'Account deleted successfully');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return $this->fail('Current password is incorrect.', 422);
        }
        $user->password = $data['new_password'];
        $user->save();
        log_activity('update', 'Password updated from the app.', $user);

        return $this->ok(null, 'Password updated successfully');
    }

    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->first();
        if ($user) {
            $this->sendResetCode($user);
        }

        return $this->ok(null, 'If the email exists, a reset code has been sent');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return $this->fail('Invalid or expired code', 422);
        }
        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        if (! $record || ! Hash::check($data['code'], $record->token) || ($record->created_at && now()->diffInMinutes($record->created_at) > 60)) {
            return $this->fail('Invalid or expired code', 422);
        }
        $user->password = $data['password'];
        $user->save();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->tokens()->delete();

        return $this->ok(null, 'Password updated successfully');
    }

    public function resendEmailOtp(Request $request)
    {
        $user = $request->user();
        if ($user->email_verified_at) {
            return $this->ok(null, 'Email already verified');
        }
        $this->sendEmailOtp($user);

        return $this->ok(null, 'Verification code sent');
    }

    public function verifyEmailOtp(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $valid = $user->email_otp
            && $user->email_otp_expires_at
            && $user->email_otp_expires_at->isFuture()
            && Hash::check($data['code'], $user->email_otp);

        if (! $valid) {
            return $this->fail('Invalid or expired code', 422);
        }

        $user->email_verified_at = now();
        $user->email_otp = null;
        $user->email_otp_expires_at = null;
        $user->save();

        return $this->ok(['user' => AppPresenter::user($user)], 'Email verified successfully');
    }

    public function twoFactorSetup(Request $request)
    {
        $user = $request->user();
        if (! $user->email_verified_at) {
            return $this->fail('Please verify your email first', 422);
        }
        $secret = $user->two_factor_secret['secret'] ?? null;
        if (! $secret) {
            $secret = $this->generateTotpSecret();
            $user->two_factor_secret = ['secret' => $secret];
            $user->two_factor_confirmed_at = null;
            $user->save();
        }
        $issuer = rawurlencode((string) setting('app_name', config('app.name')));
        $label = rawurlencode($issuer.':'.$user->email);

        return $this->ok([
            'secret' => $secret,
            'otpauth_url' => 'otpauth://totp/'.$label.'?secret='.$secret.'&issuer='.$issuer.'&algorithm=SHA1&digits=6&period=30',
        ]);
    }

    public function twoFactorConfirm(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $secret = $user->two_factor_secret['secret'] ?? null;
        if (! $secret || ! $this->verifyTotp($secret, $data['code'])) {
            return $this->fail('Invalid code', 422);
        }
        $user->two_factor_confirmed_at = now();
        $user->save();
        log_activity('security', 'Two-factor authentication enabled.', $user);

        return $this->ok(null, 'Two-factor enabled');
    }

    public function twoFactorVerify(Request $request)
    {
        $data = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);
        $user = User::where('pending_2fa_challenge', $data['challenge_token'])->first();
        if (! $user) {
            return $this->fail('Invalid or expired code', 422);
        }
        $secret = $user->two_factor_secret['secret'] ?? null;
        if (! $secret || ! $this->verifyTotp($secret, $data['code'])) {
            return $this->fail('Invalid code', 422);
        }
        $user->pending_2fa_challenge = null;
        $user->save();

        return $this->loginResponse($user, 'Logged in successfully');
    }

    public function twoFactorDisable(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $secret = $user->two_factor_secret['secret'] ?? null;
        if (! $secret || ! $this->verifyTotp($secret, $data['code'])) {
            return $this->fail('Invalid code', 422);
        }
        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->pending_2fa_challenge = null;
        $user->save();
        log_activity('security', 'Two-factor authentication disabled.', $user);

        return $this->ok(null, 'Two-factor disabled');
    }

    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return $this->ok(null, 'Logged out successfully');
    }

    private function loginResponse(User $user, string $message)
    {
        $user->forceFill(['last_seen_at' => now()])->save();

        return response()->json([
            'status' => true,
            'message' => $message,
            'data' => [
                'user' => AppPresenter::user($user, 'auth'),
                'token' => $this->issueToken($user),
            ],
        ]);
    }

    private function issueToken(User $user): string
    {
        return $user->createToken('mobile')->plainTextToken;
    }

    private function createSocialUser(string $email, string $name, string $provider, ?string $providerId = null, ?string $phone = null): User
    {
        $prefix = (string) setting('username_prefix', 'Drama');
        $username = $prefix.'_'.random_int(10000, 99999);
        while (User::where('username', $username)->exists()) {
            $username = $prefix.'_'.random_int(10000, 99999);
        }
        $uid = 'DR-'.strtoupper(Str::random(6));
        while (User::where('uid', $uid)->exists()) {
            $uid = 'DR-'.strtoupper(Str::random(6));
        }

        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->phone = $phone;
        $user->username = $username;
        $user->uid = $uid;
        $user->referral_code = $uid;
        $user->password = Str::random(32);
        $user->coins = (int) setting('welcome_bonus_coins', 10);
        $user->provider = $provider;
        $user->provider_id = $providerId;
        $user->signup_source = 'App';
        $user->status = 'active';
        $user->role = 'user';
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function applyReferral(User $user, string $code): void
    {
        if (! setting_bool('invite_enabled', true)) {
            return;
        }
        $code = strtoupper(trim($code));
        $inviter = User::where('referral_code', $code)->orWhere('uid', $code)->first();
        if (! $inviter || $inviter->id === $user->id) {
            return;
        }
        $inviterCoins = (int) setting('invite_inviter_coins', 50);
        $inviteeCoins = (int) setting('invite_invitee_coins', 30);
        Referral::create([
            'inviter_id' => $inviter->id,
            'invitee_id' => $user->id,
            'code' => $code,
            'inviter_coins' => $inviterCoins,
            'invitee_coins' => $inviteeCoins,
        ]);
        $inviter->increment('coins', $inviterCoins);
        $user->increment('coins', $inviteeCoins);
        $user->referred_by = $inviter->uid;
        $user->save();
    }

    private function sendEmailOtp(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $user->email_otp = Hash::make($code);
        $user->email_otp_expires_at = now()->addMinutes(15);
        $user->save();

        $appName = (string) setting('app_name', config('app.name'));
        $body = "Your verification code is {$code}. Use it to verify your email address on {$appName}.";
        try {
            Mail::raw($body, fn ($message) => $message->to($user->email)->subject("Your verification code: {$code}"));
        } catch (\Throwable $e) {
            log_activity('email', 'Email OTP for '.$user->email.' could not be sent: '.$e->getMessage(), $user);
        }
    }

    private function sendResetCode(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($code), 'created_at' => now()]
        );
        $appName = (string) setting('app_name', config('app.name'));
        $body = "Use this code to reset your {$appName} password: {$code}";
        try {
            Mail::raw($body, fn ($message) => $message->to($user->email)->subject('Reset your password'));
        } catch (\Throwable $e) {
            log_activity('email', 'Password reset code for '.$user->email.' could not be sent: '.$e->getMessage(), $user);
        }
    }

    private function decodeJwt(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) < 2) {
            return [];
        }
        $payload = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);

        return is_array($payload) ? $payload : [];
    }

    private function generateTotpSecret(int $length = 16): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $secret;
    }

    private function verifyTotp(string $secret, string $code): bool
    {
        $base32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = '';
        foreach (str_split(strtoupper($secret)) as $character) {
            $position = strpos($base32, $character);
            if ($position === false) {
                continue;
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $key .= chr(bindec($byte));
            }
        }
        $timeSlice = intdiv(time(), 30);
        foreach ([$timeSlice - 1, $timeSlice, $timeSlice + 1] as $slice) {
            $hash = hash_hmac('sha1', pack('N*', 0).pack('N*', $slice), $key, true);
            $offset = ord($hash[19]) & 0x0F;
            $value = ((ord($hash[$offset]) & 0x7F) << 24)
                | ((ord($hash[$offset + 1]) & 0xFF) << 16)
                | ((ord($hash[$offset + 2]) & 0xFF) << 8)
                | (ord($hash[$offset + 3]) & 0xFF);
            if (str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT) === str_pad($code, 6, '0', STR_PAD_LEFT)) {
                return true;
            }
        }
        return false;
    }
}
