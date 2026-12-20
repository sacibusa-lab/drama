@extends('layouts.public')
@section('title', 'Invite friends - ' . setting('app_name', 'DrameReel'))
@section('content')
@php
    $appName = setting('app_name', 'DrameReel');
    $shareText = 'Watch short dramas with me on ' . $appName . '! Use my invite code ' . $inviteCode . ' and get ' . $inviteeCoins . ' free coins.';
@endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6">

    <div class="relative overflow-hidden rounded-3xl p-6 sm:p-10" style="background: linear-gradient(135deg, #3a0a16 0%, #1a0b12 45%, #09090b 100%); border: 1px solid color-mix(in srgb, var(--accent-primary) 35%, transparent);">
        <div aria-hidden="true" class="absolute -right-16 -top-16 w-72 h-72 rounded-full opacity-30 blur-3xl" style="background: var(--accent-primary);"></div>
        <div class="relative flex flex-col md:flex-row md:items-center gap-8">
            <div class="flex-1">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-black/30 border border-white/10 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-amber-300">
                    <i data-lucide="gift" class="w-3.5 h-3.5"></i> Invite friends
                </span>
                <h1 class="mt-4 text-2xl sm:text-4xl font-black tracking-tight text-white">Invite friends, earn coins</h1>
                <p class="mt-3 text-sm sm:text-base text-zinc-300 max-w-lg leading-relaxed">You get {{ $inviterCoins }} coins for every friend who joins with your code. They get {{ $inviteeCoins }} coins too.</p>
            </div>

            <div class="w-full md:w-80 rounded-2xl p-5 bg-black/40 border border-white/10 backdrop-blur" x-data="{ copied: false, shared: false }">
                <div class="text-xs font-semibold text-zinc-400">Your invite code</div>
                <button type="button"
                        @click="navigator.clipboard.writeText(@js($inviteCode)).then(() => { copied = true; setTimeout(() => copied = false, 1800) })"
                        class="mt-2 w-full flex items-center justify-between gap-3 rounded-xl px-4 py-3.5 text-left transition-colors hover:bg-white/5"
                        style="border: 1px dashed rgba(245, 185, 66, 0.55); background: rgba(245, 185, 66, 0.06);">
                    <span class="text-2xl font-black tracking-[0.15em] text-amber-300 font-mono">{{ $inviteCode }}</span>
                    <span class="text-xs font-bold text-zinc-300 inline-flex items-center gap-1">
                        <i data-lucide="copy" class="w-4 h-4" x-show="!copied"></i>
                        <i data-lucide="check" class="w-4 h-4 text-emerald-400" x-show="copied" x-cloak></i>
                        <span x-text="copied ? 'Copied' : 'Copy'"></span>
                    </span>
                </button>
                <button type="button"
                        @click="const d = { text: @js($shareText), url: @js(url('/')) }; if (navigator.share) { navigator.share(d).catch(() => {}) } else { navigator.clipboard.writeText(d.text + '\n' + d.url).then(() => { shared = true; setTimeout(() => shared = false, 2200) }) }"
                        class="mt-3 w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white shadow-lg hover:opacity-90"
                        style="background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%);">
                    <i data-lucide="share-2" class="w-4 h-4"></i>
                    <span x-text="shared ? 'Invite copied, paste it in any chat' : 'Share invite'"></span>
                </button>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div class="rounded-2xl p-5 flex items-center gap-4" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center bg-zinc-900 border border-zinc-800"><i data-lucide="users" class="w-5 h-5 text-zinc-300"></i></div>
            <div>
                <div class="text-2xl font-black text-white">{{ $friendsJoined }}</div>
                <div class="text-xs text-zinc-500">Friends joined</div>
            </div>
        </div>
        <div class="rounded-2xl p-5 flex items-center gap-4" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="w-11 h-11 rounded-xl flex items-center justify-center bg-amber-500/10 border border-amber-500/20"><i data-lucide="coins" class="w-5 h-5 text-amber-400"></i></div>
            <div>
                <div class="text-2xl font-black text-amber-300">{{ $coinsEarned }}</div>
                <div class="text-xs text-zinc-500">Coins earned</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl p-6" style="background-color: #09090b; border: 1px solid #18181b;">
            <h2 class="text-base font-bold text-white mb-4">How it works</h2>
            <div class="flex items-start gap-3 mb-4">
                <span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-black" style="color: var(--accent-primary); background: color-mix(in srgb, var(--accent-primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--accent-primary) 45%, transparent);">1</span>
                <p class="text-sm text-zinc-300 pt-1 leading-relaxed">Share your code with friends.</p>
            </div>
            <div class="flex items-start gap-3 mb-4">
                <span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-black" style="color: var(--accent-primary); background: color-mix(in srgb, var(--accent-primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--accent-primary) 45%, transparent);">2</span>
                <p class="text-sm text-zinc-300 pt-1 leading-relaxed">They sign up and type your code: they get {{ $inviteeCoins }} coins.</p>
            </div>
            <div class="flex items-start gap-3 ">
                <span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-black" style="color: var(--accent-primary); background: color-mix(in srgb, var(--accent-primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--accent-primary) 45%, transparent);">3</span>
                <p class="text-sm text-zinc-300 pt-1 leading-relaxed">You get {{ $inviterCoins }} coins for each friend.</p>
            </div>
        </div>

        <div class="rounded-2xl p-6" style="background-color: #09090b; border: 1px solid #18181b;">
            <h2 class="text-base font-bold text-white">Have an invite code?</h2>
            <p class="text-sm text-zinc-500 mt-3">Invite codes can only be used by new accounts.</p>
        </div>
    </div>
</div>
@endsection
