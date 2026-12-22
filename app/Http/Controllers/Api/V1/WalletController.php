<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CoinPackage;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function wallet(Request $request)
    {
        $user = $request->user();
        $transactions = $user->transactions()->take(20)->get()->map(fn ($t) => [
            'id' => $t->id,
            'type' => $t->type,
            'package_name' => $t->package_name,
            'coins' => (int) $t->coins,
            'amount' => (float) $t->amount,
            'currency' => $t->currency,
            'gateway' => $t->gateway,
            'status' => $t->status,
            'paid_at' => $t->paid_at?->toIso8601String(),
            'created_at' => $t->created_at?->toIso8601String(),
        ])->values();

        return response()->json([
            'status' => true,
            'data' => [
                'user' => ApiPresenter::user($user),
                'transactions' => $transactions,
            ],
        ]);
    }

    public function coinPackages()
    {
        $packages = CoinPackage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (CoinPackage $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'coins' => (int) $p->coins,
                'bonus_coins' => (int) $p->bonus_coins,
                'total_coins' => (int) $p->coins + (int) $p->bonus_coins,
                'price_amount' => (float) $p->price_amount,
                'price_currency' => $p->price_currency,
                'bonus_active' => $p->bonus_starts_at && $p->bonus_starts_at->isPast() && (! $p->bonus_ends_at || $p->bonus_ends_at->isFuture()),
            ])->values();

        return response()->json(['status' => true, 'data' => $packages]);
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'item_type' => ['required', 'in:coins,membership'],
            'item_id' => ['required', 'integer'],
            'gateway' => ['required', 'string', 'in:google_play,app_store,paystack,stripe,paypal,flutterwave,razorpay'],
        ]);

        if ($data['item_type'] === 'coins') {
            $package = CoinPackage::where('is_active', true)->find($data['item_id']);
            if (! $package) {
                return response()->json(['status' => false, 'message' => 'This package is no longer available.'], 404);
            }
            $name = $package->name;
            $coins = (int) $package->coins + (int) ($package->bonus_coins ?? 0);
            $amount = $package->price_amount;
            $currency = $package->price_currency;
        } else {
            $package = MembershipPackage::where('is_active', true)->find($data['item_id']);
            if (! $package) {
                return response()->json(['status' => false, 'message' => 'This package is no longer available.'], 404);
            }
            $name = $package->name;
            $coins = 0;
            $amount = $package->effectivePrice();
            $currency = $package->currency;
        }

        $isStore = in_array($data['gateway'], ['google_play', 'app_store'], true);
        $transaction = Transaction::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'type' => $data['item_type'],
            'package_id' => $package->id,
            'package_name' => $name,
            'coins' => $coins,
            'amount' => $amount,
            'currency' => $currency,
            'gateway' => $data['gateway'],
            'status' => 'pending',
            'provider_ref' => $isStore ? (string) Str::ulid() : strtoupper($data['gateway']) . '-' . strtoupper((string) Str::ulid()),
            'payload' => ['source' => 'app'],
        ]);

        $payload = [
            'transaction_id' => $transaction->id,
            'gateway' => $transaction->gateway,
            'item_type' => $transaction->type,
            'package_name' => $transaction->package_name,
            'coins' => (int) $transaction->coins,
            'amount' => (float) $transaction->amount,
            'currency' => $transaction->currency,
            'status' => $transaction->status,
        ];
        if ($isStore) {
            $payload['product_id'] = $package->code;
            $payload['verify_url'] = url('/api/v1/payments/' . ($data['gateway'] === 'app_store' ? 'app-store' : 'google-play') . '/verify');
        } else {
            $payload['payment_url'] = url('/wallet/pay/' . $transaction->id);
        }

        return response()->json(['status' => true, 'data' => $payload]);
    }

    public function membershipPackages()
    {
        $packages = MembershipPackage::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (MembershipPackage $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'days' => (int) $p->days,
                'description' => $p->description,
                'amount' => (float) $p->amount,
                'promo_amount' => $p->promo_amount !== null ? (float) $p->promo_amount : null,
                'effective_amount' => (float) $p->effectivePrice(),
                'currency' => $p->currency,
            ])->values();

        return response()->json(['status' => true, 'data' => $packages]);
    }
}
