@extends('layouts.public')
@section('title', 'Checkout - ' . setting('app_name', 'DrameReel'))
@section('content')
<div class="site-container py-16 flex items-center justify-center min-h-[60vh]">
    <div class="max-w-md w-full p-8 bg-zinc-950/40 border border-zinc-900 rounded-3xl space-y-6">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-xl bg-rose-600 flex items-center justify-center mx-auto" style="background: var(--accent-primary);"><i data-lucide="credit-card" class="w-6 h-6 text-white"></i></div>
            <h1 class="text-2xl font-extrabold text-white Outfit">Secure Checkout</h1>
            <p class="text-xs text-zinc-500">Complete your payment to activate your purchase.</p>
        </div>
        <div class="rounded-2xl border border-zinc-800 bg-zinc-900/50 p-5 space-y-3 text-sm">
            <div class="flex justify-between"><span class="text-zinc-400">Order</span><span class="text-zinc-200 font-mono text-xs">{{ $transaction->id }}</span></div>
            <div class="flex justify-between"><span class="text-zinc-400">Item</span><span class="text-white font-semibold">{{ $transaction->package_name }}</span></div>
            <div class="flex justify-between"><span class="text-zinc-400">Gateway</span><span class="text-white font-semibold">{{ ucfirst($transaction->gateway) }}</span></div>
            <div class="flex justify-between"><span class="text-zinc-400">Status</span><span class="text-amber-400 font-semibold">{{ ucfirst($transaction->status) }}</span></div>
            <div class="border-t border-zinc-800 pt-3 flex justify-between text-lg"><span class="text-zinc-300 font-semibold">Total</span><span class="text-white font-bold">{{ money($transaction->amount, $transaction->currency) }}</span></div>
        </div>
        <form method="POST" action="{{ url('/wallet/pay/' . $transaction->id . '/complete') }}">@csrf<button type="submit" class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-xl">Pay Now · {{ money($transaction->amount, $transaction->currency) }}</button></form>
        <form method="POST" action="{{ url('/wallet/pay/' . $transaction->id . '/cancel') }}">@csrf<button type="submit" class="w-full py-3 bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 text-zinc-300 text-sm font-bold rounded-xl">Cancel Payment</button></form>
        <p class="text-center text-[11px] text-zinc-500">Demo payment gateway in test mode. No real charge will be made.</p>
    </div>
</div>
@endsection
