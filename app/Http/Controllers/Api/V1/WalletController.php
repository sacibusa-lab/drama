<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CoinPackage;
use App\Models\MembershipPackage;
use App\Support\ApiPresenter;
use Illuminate\Http\Request;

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
