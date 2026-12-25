<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (auth()->check()) return redirect('/');
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $user = Auth::user();
        if ($user->is_banned) {
            Auth::logout();
            return back()->withErrors(['email' => 'Your account has been suspended. Please contact support.']);
        }

        $redirect = $this->safeRedirect($request);

        if ($user->two_factor_confirmed_at) {
            Auth::logout();
            $request->session()->put('login.2fa', [
                'user_id' => $user->id,
                'remember' => $request->boolean('remember'),
                'redirect' => $redirect,
            ]);

            return redirect('/login/2fa');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_seen_at' => now()])->save();
        log_activity('login', 'User logged into admin dashboard.', $user);

        if ($redirect) {
            return redirect($redirect);
        }
        return redirect($user->isAdmin() ? '/dashboard' : '/');
    }

    public function showTwoFactor(Request $request)
    {
        if (auth()->check()) return redirect('/');
        if (empty($request->session()->get('login.2fa.user_id'))) return redirect('/login');
        return view('auth.two-factor');
    }

    public function verifyTwoFactor(Request $request)
    {
        if (auth()->check()) return redirect('/');
        $pending = $request->session()->get('login.2fa');
        if (empty($pending['user_id'])) return redirect('/login');

        $data = $request->validate(['code' => ['required', 'digits:6']]);
        $user = User::find($pending['user_id']);
        $secret = $user?->two_factor_secret['secret'] ?? null;
        if (!$user || !$secret || !Totp::verify($secret, $data['code'])) {
            return back()->withErrors(['code' => 'Invalid verification code.']);
        }

        $request->session()->forget('login.2fa');
        Auth::login($user, (bool) ($pending['remember'] ?? false));
        $request->session()->regenerate();
        $user->forceFill(['last_seen_at' => now()])->save();
        log_activity('login', 'User logged in with two-factor authentication.', $user);

        $redirect = $pending['redirect'] ?? null;
        if (is_string($redirect) && $this->isSafeRedirect($redirect)) {
            return redirect($redirect);
        }
        return redirect($user->isAdmin() ? '/dashboard' : '/');
    }

    private function safeRedirect(Request $request): ?string
    {
        $redirect = $request->input('redirect');
        if (!is_string($redirect) || !$this->isSafeRedirect($redirect)) return null;
        return $redirect;
    }

    private function isSafeRedirect(string $redirect): bool
    {
        if ($redirect === '' || !str_starts_with($redirect, '/')) return false;
        if (str_starts_with($redirect, '//') || str_contains($redirect, '\\')) return false;
        return !preg_match('/[\x00-\x1F\x7F]/', $redirect);
    }

    public function showRegister()
    {
        if (auth()->check()) return redirect('/');
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $prefix = setting('username_prefix', 'Drama');
        $uid = 'DR-' . strtoupper(Str::random(6));
        while (User::where('uid', $uid)->exists()) $uid = 'DR-' . strtoupper(Str::random(6));
        $username = $prefix . '_' . random_int(10000, 99999);
        $bonus = (int) setting('welcome_bonus_coins', 10);

        $user = User::create([
            'name' => $data['name'],
            'username' => $username,
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'uid' => $uid,
            'role' => 'user',
            'coins' => $bonus,
            'referral_code' => $uid,
            'provider' => 'email',
            'signup_source' => 'Web',
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        log_activity('register', 'New user registered: ' . $user->name . ' (' . $user->uid . ')', $user);

        return redirect('/');
    }

    public function logout(Request $request)
    {
        $user = auth()->user();
        if ($user) log_activity('logout', 'User logged out.', $user);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            return back()->withInput()->withErrors(['email' => 'We could not find an account with that email address.']);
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
            if (!app()->environment('production')) session(['demo_reset_code' => $code]);
        }
        $redirect = redirect('/reset-password?email=' . urlencode($user->email))->with('success', 'We have sent a reset code to your email address.');
        if (!app()->environment('production')) $redirect->with('demo_reset_code', $code);
        return $redirect;
    }

    public function showReset(Request $request)
    {
        return view('auth.reset', ['email' => $request->query('email', '')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);
        $row = DB::table('password_reset_tokens')->where('email', $data['email'])->first();
        if (!$row || !Hash::check($data['code'], $row->token)) {
            return back()->withInput()->withErrors(['code' => 'The reset code is invalid or has expired.']);
        }
        $user = User::where('email', $data['email'])->first();
        if (!$user) return back()->withErrors(['email' => 'Account not found.']);
        $user->password = Hash::make($data['password']);
        $user->save();
        DB::table('password_reset_tokens')->where('email', $data['email'])->delete();
        return redirect('/login')->with('success', 'Your password has been updated. Please sign in.');
    }

    public function socialStub(string $provider)
    {
        return redirect('/login')->with('error', ucfirst($provider) . ' login is not configured yet.');
    }
}
