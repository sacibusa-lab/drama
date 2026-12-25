<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\ApiController;
use App\Models\CoinPackage;
use App\Models\EpisodeUnlock;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use App\Services\StoreReceiptVerifier;
use App\Support\AppPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WalletController extends ApiController
{
    public function coinPackages()
    {
        $packages = CoinPackage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (CoinPackage $package) {
                $starts = $package->bonus_starts_at;
                $ends = $package->bonus_ends_at;
                $active = (int) $package->bonus_coins > 0
                    && (! $starts || $starts->isPast())
                    && (! $ends || $ends->isFuture())
                    && ($ends || $starts);

                return [
                    'code' => $package->code,
                    'name' => $package->name,
                    'coins' => (int) $package->coins,
                    'price_amount' => (float) $package->price_amount,
                    'price_currency' => $package->price_currency ?: 'NGN',
                    'bonus_active' => $active,
                    'bonus_coins' => $active ? (int) $package->bonus_coins : 0,
                    'bonus_ends_at' => $active ? AppPresenter::iso($ends) : null,
                    'bonus_seconds_remaining' => $active && $ends ? max(0, now()->diffInSeconds($ends, false)) : 0,
                ];
            })->values()->all();

        return response()->json(['data' => $packages]);
    }

    public function membershipPackages()
    {
        $currency = (string) setting('store_currency', setting('currency', 'NGN'));
        $packages = MembershipPackage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (MembershipPackage $package) use ($currency) {
                $starts = $package->promo_starts_at;
                $ends = $package->promo_ends_at;
                $hasPromo = (float) $package->promo_amount > 0
                    && (! $starts || $starts->isPast())
                    && (! $ends || $ends->isFuture());
                $price = (float) $package->amount;
                $current = $hasPromo ? (float) $package->promo_amount : $price;

                return [
                    'code' => $package->code,
                    'name' => $package->name,
                    'duration_days' => (int) $package->days,
                    'description' => (string) ($package->description ?? ''),
                    'price_amount' => $price,
                    'price_currency' => $package->currency ?: $currency,
                    'promo_price_amount' => (float) $package->promo_amount,
                    'promo_starts_at' => AppPresenter::iso($starts),
                    'promo_ends_at' => AppPresenter::iso($ends),
                    'promo_active' => $hasPromo,
                    'current_price_amount' => $current,
                    'original_price_amount' => $price,
                    'discount_percent' => $hasPromo && $price > 0 ? (int) round((1 - ($current / $price)) * 100) : 0,
                    'promo_seconds_remaining' => $hasPromo && $ends ? max(0, now()->diffInSeconds($ends, false)) : 0,
                ];
            })->values()->all();

        return response()->json(['data' => $packages]);
    }

    public function providers(Request $request)
    {
        $platform = $this->platform($request);
        $config = payment_gateways_config();

        $enabled = [];
        foreach (['stripe', 'paypal', 'flutterwave', 'razorpay', 'paystack', 'google_play', 'app_store'] as $key) {
            $gateway = $config[$key] ?? [];
            $platforms = array_map('strval', (array) ($gateway['platforms'] ?? []));
            $enabled[$key] = ! empty($gateway['enabled']) && in_array($platform, $platforms, true);
        }

        return response()->json(['data' => ['enabled' => $enabled, 'platform' => $platform]]);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'package_code' => ['required', 'string'],
            'provider' => ['required', 'string', 'in:stripe,paypal,flutterwave,razorpay,paystack,google_play,app_store'],
        ]);
        $user = $request->user();
        if ($denied = $this->verifiedOrFail($user)) {
            return $denied;
        }

        $package = CoinPackage::where('is_active', true)->where('code', $data['package_code'])->first();
        $type = 'coins';
        if (! $package) {
            $package = MembershipPackage::where('is_active', true)->where('code', $data['package_code'])->first();
            $type = 'membership';
        }
        if (! $package) {
            return $this->fail('Package not found.', 404);
        }

        if ($type === 'coins') {
            $name = $package->name;
            $coins = (int) $package->coins;
            $amount = (float) $package->price_amount;
            $currency = $package->price_currency ?: 'NGN';
        } else {
            $name = $package->name;
            $coins = 0;
            $amount = (float) $package->effectivePrice();
            $currency = $package->currency ?: 'NGN';
        }

        $provider = $data['provider'];
        $transaction = Transaction::create([
            'id' => strtolower((string) Str::ulid()),
            'user_id' => $user->id,
            'type' => $type,
            'package_id' => $package->id,
            'package_name' => $name,
            'coins' => $coins,
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $provider,
            'status' => 'pending',
            'provider_ref' => strtoupper($provider).'-'.strtoupper((string) Str::ulid()),
            'payload' => ['package_code' => $package->code, 'platform' => $this->platform($request)],
        ]);

        $response = [
            'payment_order_id' => $transaction->id,
            'provider' => $provider,
            'status' => $transaction->status,
            'item_type' => $type,
            'package_code' => $package->code,
            'package_name' => $name,
            'coins' => $coins,
            'amount' => $amount,
            'currency' => $currency,
        ];
        if (in_array($provider, ['google_play', 'app_store'], true)) {
            $response['product_id'] = $package->code;
        } else {
            $response['redirect_url'] = url('/wallet/pay/'.$transaction->id);
        }

        return $this->ok($response);
    }

    public function orderShow(Request $request, string $order)
    {
        $transaction = Transaction::where('user_id', $request->user()->id)->find($order);
        if (! $transaction) {
            return $this->fail('Payment order not found.', 404);
        }

        return response()->json(['data' => [
            'payment_order_id' => $transaction->id,
            'provider' => $transaction->gateway,
            'status' => $transaction->status,
            'coins' => (int) $transaction->coins,
            'paid_at' => AppPresenter::iso($transaction->paid_at),
        ]]);
    }

    public function paymentOrders(Request $request)
    {
        $paginator = $request->user()->transactions()->orderByDesc('created_at')->orderByDesc('id')->paginate(20);
        $items = collect($paginator->items())->map(fn (Transaction $transaction) => [
            'payment_order_id' => $transaction->id,
            'provider' => $transaction->gateway,
            'status' => $transaction->status,
            'item_type' => $transaction->type,
            'coins' => (int) $transaction->coins,
            'amount' => (float) $transaction->amount,
            'currency' => $transaction->currency,
            'package_code' => $this->packageCode($transaction),
            'package_name' => $transaction->package_name,
            'paid_at' => AppPresenter::iso($transaction->paid_at),
            'created_at' => AppPresenter::iso($transaction->created_at),
        ])->values()->all();

        return response()->json(['data' => [
            'items' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]]);
    }

    public function unlockedEpisodes(Request $request)
    {
        $paginator = EpisodeUnlock::where('user_id', $request->user()->id)
            ->with(['episode.series'])
            ->orderByDesc('created_at')
            ->paginate(20);

        $items = collect($paginator->items())->map(function (EpisodeUnlock $unlock) {
            $episode = $unlock->episode;
            $series = $episode?->series;

            return [
                'id' => $unlock->id,
                'series_id' => $series?->id,
                'series_title' => $series?->title,
                'series_slug' => $series?->slug,
                'poster_url' => $series ? AppPresenter::url($series->poster) : '',
                'episode_number' => (int) ($episode?->number ?? 0),
                'coins_spent' => (int) $unlock->coins_spent,
                'unlock_method' => $unlock->method,
                'created_at' => AppPresenter::iso($unlock->created_at),
            ];
        })->values()->all();

        return $this->ok([
            'items' => $items,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function googlePlayVerify(Request $request, StoreReceiptVerifier $verifier)
    {
        $data = $request->validate([
            'package_code' => ['required', 'string'],
            'product_id' => ['required', 'string'],
            'purchase_token' => ['required', 'string'],
        ]);
        $user = $request->user();
        $package = CoinPackage::where('code', $data['package_code'])->first()
            ?: MembershipPackage::where('code', $data['package_code'])->first();
        if (! $package) {
            return $this->fail('Package not found.', 404);
        }

        $result = $verifier->googlePlay($data['purchase_token'], $data['product_id']);
        if ($result === false) {
            log_activity('payment', 'Google Play purchase rejected for user '.$user->id.'.', $user);
            return $this->fail('The Google Play purchase could not be verified.', 422);
        }
        if ($result === null) {
            log_activity('payment', 'Google Play purchase rejected: server verification is not configured.', $user);
            return $this->fail('Store purchases cannot be verified on this server right now.', 422);
        }

        $this->grantStorePurchase($user, $package, 'google_play', $data['purchase_token']);

        return $this->ok([
            'user' => AppPresenter::user($user->fresh()),
        ], 'Purchase verified successfully.');
    }

    public function appStoreVerify(Request $request, StoreReceiptVerifier $verifier)
    {
        $data = $request->validate([
            'package_code' => ['required', 'string'],
            'product_id' => ['required', 'string'],
            'receipt_data' => ['required', 'string'],
        ]);
        $user = $request->user();
        $package = CoinPackage::where('code', $data['package_code'])->first()
            ?: MembershipPackage::where('code', $data['package_code'])->first();
        if (! $package) {
            return $this->fail('Package not found.', 404);
        }

        $result = $verifier->appStore($data['receipt_data']);
        if ($result === false) {
            log_activity('payment', 'App Store receipt rejected for user '.$user->id.'.', $user);
            return $this->fail('The App Store receipt could not be verified.', 422);
        }
        if ($result === null) {
            log_activity('payment', 'App Store receipt rejected: server verification is not configured.', $user);
            return $this->fail('Store purchases cannot be verified on this server right now.', 422);
        }

        $this->grantStorePurchase($user, $package, 'app_store', $data['receipt_data']);

        return $this->ok([
            'user' => AppPresenter::user($user->fresh()),
        ], 'Purchase verified successfully.');
    }

    private function grantStorePurchase($user, $package, string $gateway, string $reference): void
    {
        $isCoins = $package instanceof CoinPackage;
        $transaction = Transaction::create([
            'id' => strtolower((string) Str::ulid()),
            'user_id' => $user->id,
            'type' => $isCoins ? 'coins' : 'membership',
            'package_id' => $package->id,
            'package_name' => $package->name,
            'coins' => $isCoins ? (int) $package->coins : 0,
            'amount' => $isCoins ? (float) $package->price_amount : (float) $package->effectivePrice(),
            'currency' => $isCoins ? ($package->price_currency ?: 'NGN') : ($package->currency ?: 'NGN'),
            'gateway' => $gateway,
            'status' => 'pending',
            'provider_ref' => mb_substr($reference, 0, 190),
            'payload' => ['package_code' => $package->code],
        ]);
        mark_transaction_paid($transaction, ['provider_ref' => $transaction->provider_ref]);
    }

    private function packageCode(Transaction $transaction): string
    {
        $payload = is_array($transaction->payload) ? $transaction->payload : [];
        if (! empty($payload['package_code'])) {
            return (string) $payload['package_code'];
        }
        $table = $transaction->type === 'membership' ? MembershipPackage::class : CoinPackage::class;
        return (string) ($transaction->package_id ? $table::where('id', $transaction->package_id)->value('code') : '');
    }
}
