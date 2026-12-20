@extends('layouts.public')
@section('title', 'Invoice ' . $transaction->id . ' - ' . setting('app_name', 'DrameReel'))
@section('content')
<div class="site-container py-12 max-w-3xl">
    <div class="rounded-3xl border border-zinc-800 bg-zinc-950 p-8 space-y-6">
        <div class="flex items-start justify-between gap-4 border-b border-zinc-800 pb-6">
            <div><h1 class="text-2xl font-extrabold text-white Outfit">Invoice</h1><p class="text-xs text-zinc-500 mt-1">Order #{{ $transaction->id }}</p></div>
            <div class="text-end"><div class="text-lg font-black text-white">{{ setting('app_name', 'DrameReel') }}</div><div class="text-xs text-zinc-500">{{ setting('support_email', 'support@mail.com') }}</div></div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4 text-sm">
            <div><p class="text-zinc-500 text-xs uppercase font-bold">Billed To</p><p class="text-white font-semibold mt-1">{{ $transaction->user->name }}</p><p class="text-zinc-400 text-xs">{{ $transaction->user->email }}</p><p class="text-zinc-400 text-xs">{{ $transaction->user->uid }}</p></div>
            <div class="sm:text-end"><p class="text-zinc-500 text-xs uppercase font-bold">Payment Details</p><p class="text-zinc-300 mt-1">Gateway: {{ ucfirst($transaction->gateway) }}</p><p class="text-zinc-300">Status: {{ ucfirst($transaction->status) }}</p><p class="text-zinc-300">Date: {{ $transaction->created_at->format('M d, Y H:i') }}</p>@if($transaction->paid_at)<p class="text-zinc-300">Paid: {{ $transaction->paid_at->format('M d, Y H:i') }}</p>@endif</div>
        </div>
        <table class="w-full text-sm"><thead><tr class="text-start text-zinc-500 border-b border-zinc-800"><th class="py-2 text-start font-semibold">Description</th><th class="py-2 text-end font-semibold">Amount</th></tr></thead><tbody><tr><td class="py-4 text-white">{{ $transaction->package_name }} @if($transaction->coins > 0)<span class="text-zinc-500">({{ num($transaction->coins) }} coins)</span>@endif</td><td class="py-4 text-end text-white font-semibold">{{ money($transaction->amount, $transaction->currency) }}</td></tr></tbody><tfoot><tr class="border-t border-zinc-800"><td class="py-4 text-zinc-300 font-bold">Total</td><td class="py-4 text-end text-white font-bold text-lg">{{ money($transaction->amount, $transaction->currency) }}</td></tr></tfoot></table>
        <div class="flex justify-between pt-4"><a href="{{ url('/wallet') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">&larr; Back to Wallet</a><button onclick="window.print()" class="px-4 py-2 bg-zinc-900 border border-zinc-800 rounded-xl text-xs font-bold text-zinc-200">Print Invoice</button></div>
    </div>
</div>
@endsection
