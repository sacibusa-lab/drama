<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Episode;
use App\Models\EpisodeUnlock;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    public function google(Request $request)
    {
        $email = $request->input('email');
        if (!$email && $request->filled('id_token')) $email = $this->decodeJwtEmail((string) $request->input('id_token'));
        if (!$email) return response()->json(['status' => false, 'message' => 'Invalid Google token.'], 422);
        $user = User::where('email', $email)->first();
        if (!$user) {
            $user = $this->createUser($request, $email, $request->input('name') ?: Str::before($email, '@'), 'google');
        }
        return $this->authResponse($user);
    }

    public function apple(Request $request)
    {
        $email = $request->input('email');
        if (!$email && $request->filled('identityToken')) $email = $this->decodeJwtEmail((string) $request->input('identityToken'));
        if (!$email) return response()->json(['status' => false, 'message' => 'Invalid Apple identity token.'], 422);
        $user = User::where('email', $email)->first();
        if (!$user) $user = $this->createUser($request, $email, $request->input('name') ?: Str::before($email, '@'), 'apple');
        return $this->authResponse($user);
    }

    public function phone(Request $request)
    {
        $phone = $request->input('phone') ?: $request->input('phone_number');
        if (!$phone) return response()->json(['status' => false, 'message' => 'Phone number is required.'], 422);
        $user = User::where('phone', $phone)->first();
        if (!$user) {
            $email = $phone . '@phone.local';
            $user = User::where('email', $email)->first();
            if (!$user) $user = $this->createUser($request, $email, $request->input('name') ?: 'User ' . substr(preg_replace('/\D/', '', $phone), -4), 'phone', $phone);
        }
        return $this->authResponse($user);
    }

    public function admobSsv(Request $request, \App\Services\AdMobSsvVerifier $verifier)
    {
        if (! $verifier->verify($request)) {
            log_activity('webhook', 'AdMob SSV callback rejected (invalid signature).');
            return response('Invalid signature', 403);
        }
        $userId = $request->query('user_id');
        $custom = (string) $request->query('custom_data', '');
        $data = json_decode($custom, true);
        if (is_array($data) && !empty($data['episode_id']) && $userId) {
            $episode = Episode::find((int) $data['episode_id']);
            $user = User::find((int) $userId);
            if ($episode && $user && ! EpisodeUnlock::where('user_id', $user->id)->where('episode_id', $episode->id)->exists()) {
                $limit = (int) setting('daily_ad_unlock_limit', 3);
                $used = EpisodeUnlock::where('user_id', $user->id)->where('method', 'ad')->whereDate('created_at', today())->count();
                if ($limit <= 0 || $used >= $limit) {
                    log_activity('webhook', 'AdMob SSV unlock ignored: daily ad unlock limit reached.', $user);
                } else {
                    EpisodeUnlock::create(['user_id' => $user->id, 'episode_id' => $episode->id, 'method' => 'ad', 'coins_spent' => 0]);
                    log_activity('unlock', 'Episode ' . $episode->number . ' unlocked via rewarded ad (AdMob SSV).', $user);
                }
            }
        }
        log_activity('webhook', 'AdMob SSV callback received.');
        return response('OK', 200);
    }

    public function appStoreVerify(Request $request, \App\Services\StoreReceiptVerifier $verifier)
    {
        $transactionId = $request->input('transaction_id');
        $receipt = (string) ($request->input('receipt') ?: $request->input('signedPayload') ?: '');
        if (!$request->filled('receipt') && !$transactionId && !$request->filled('signedPayload')) {
            return response()->json(['status' => false, 'message' => 'Receipt data is required.'], 422);
        }
        $tx = $transactionId ? Transaction::find($transactionId) : null;
        if ($tx && $receipt !== '') {
            $result = $verifier->appStore($receipt);
            if ($result === false) {
                log_activity('payment', 'App Store receipt rejected for order ' . $tx->id . '.');
                return response()->json(['status' => false, 'message' => 'The App Store receipt could not be verified.'], 422);
            }
            if ($result === null) {
                log_activity('payment', 'App Store receipt accepted without server verification (verifier not configured).');
            }
        }
        if ($tx) {
            mark_transaction_paid($tx, ['provider_ref' => $request->input('provider_ref') ?: $tx->provider_ref]);
        }
        return response()->json(['status' => true, 'message' => 'Receipt verified.']);
    }

    public function googlePlayVerify(Request $request, \App\Services\StoreReceiptVerifier $verifier)
    {
        $transactionId = $request->input('transaction_id');
        $purchaseToken = (string) ($request->input('purchase_token') ?: '');
        if ($purchaseToken === '' && !$transactionId) {
            return response()->json(['status' => false, 'message' => 'purchase_token is required.'], 422);
        }
        $tx = $transactionId ? Transaction::find($transactionId) : null;
        if ($tx && $purchaseToken !== '') {
            $result = $verifier->googlePlay($purchaseToken, (string) $tx->package_id);
            if ($result === false) {
                log_activity('payment', 'Google Play purchase rejected for order ' . $tx->id . '.');
                return response()->json(['status' => false, 'message' => 'The Google Play purchase could not be verified.'], 422);
            }
            if ($result === null) {
                log_activity('payment', 'Google Play purchase accepted without server verification (verifier not configured).');
            }
        }
        if ($tx) {
            mark_transaction_paid($tx, ['provider_ref' => $purchaseToken ?: $tx->provider_ref]);
        }
        return response()->json(['status' => true, 'message' => 'Purchase verified.']);
    }

    private function decodeJwtEmail(string $token): ?string
    {
        $parts = explode('.', $token);
        if (count($parts) < 2) return null;
        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        return is_array($payload) ? ($payload['email'] ?? null) : null;
    }

    private function createUser(Request $request, string $email, string $name, string $provider, ?string $phone = null): User
    {
        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->phone = $phone;
        $user->password = Str::random(32);
        $user->provider = $provider;
        $user->signup_source = 'App';
        $user->status = 'active';
        $user->role = 'user';
        $user->coins = (int) setting('welcome_bonus_coins', '10');
        $user->uid = 'DR-' . strtoupper(Str::random(6));
        while (User::where('uid', $user->uid)->exists()) $user->uid = 'DR-' . strtoupper(Str::random(6));
        $user->referral_code = $user->uid;
        $user->email_verified_at = now();
        $user->save();
        return $user;
    }

    private function authResponse(User $user)
    {
        if ($user->is_banned) {
            return response()->json(['status' => false, 'message' => 'Your account has been suspended. Please contact support.'], 403);
        }
        $user->forceFill(['last_seen_at' => now()])->save();
        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'status' => true,
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => \App\Support\ApiPresenter::user($user),
        ]);
    }
}
