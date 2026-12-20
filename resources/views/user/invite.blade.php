@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container pt-8 sm:pt-10 pb-16 space-y-6 max-w-4xl">
    <div class="text-center space-y-2">
        <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-400 mx-auto"><i data-lucide="gift" class="w-7 h-7"></i></span>
        <h1 class="mt-4 text-2xl sm:text-4xl font-black tracking-tight text-white">Invite friends, earn coins</h1>
        <p class="text-sm text-zinc-400">You get {{ $inviterCoins }} coins for every friend who joins with your code. They get {{ $inviteeCoins }} coins too.</p>
    </div>
    <div class="rounded-2xl p-6 space-y-3" style="background-color:#09090b;border:1px solid #18181b;" x-data="{ copied: false }">
        <div class="text-xs font-bold uppercase tracking-wider text-zinc-400">Your invite code</div>
        <button type="button" @click="navigator.clipboard.writeText(@js($inviteCode)).then(() => { copied = true; setTimeout(() => copied = false, 1800) })" class="mt-2 w-full flex items-center justify-between gap-3 rounded-xl px-4 py-3.5 text-left transition-colors hover:bg-white/5" style="border: 1px dashed rgba(245, 185, 66, 0.55); background: rgba(245, 185, 66, 0.06);">
            <span class="font-mono text-lg sm:text-xl font-black tracking-widest text-amber-300">{{ $inviteCode }}</span>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-300"><i :data-lucide="copied ? 'check' : 'copy'" class="w-4 h-4"></i><span x-text="copied ? 'Copied' : 'Copy'">Copy</span></span>
        </button>
        <button type="button" x-data="{ shared: false }" @click="const d = { text: @js('Watch short dramas with me on ' . $appName . '! Use my invite code ' . $inviteCode . ' and get ' . $inviteeCoins . ' free coins.'), url: @js(url('/')) }; if (navigator.share) { navigator.share(d).then(() => shared = true) } else { navigator.clipboard.writeText(d.text + '\n' + d.url).then(() => { shared = true; setTimeout(() => shared = false, 2200) }) }" class="mt-3 w-full inline-flex items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-bold text-white shadow-lg hover:opacity-90" style="background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%);"><i data-lucide="share-2" class="w-4 h-4"></i><span x-text="shared ? 'Shared!' : 'Share with friends'">Share with friends</span></button>
        <div class="grid grid-cols-2 gap-3 pt-2">
            <div class="rounded-xl border border-zinc-800 bg-zinc-900/40 p-4"><div class="text-2xl font-black text-white">{{ $friendsJoined }}</div><div class="text-xs text-zinc-500">Friends joined</div></div>
            <div class="rounded-xl border border-zinc-800 bg-zinc-900/40 p-4"><div class="text-2xl font-black text-amber-300">{{ $coinsEarned }}</div><div class="text-xs text-zinc-500">Coins earned</div></div>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="rounded-2xl p-6" style="background-color:#09090b;border:1px solid #18181b;">
            <h2 class="text-base font-bold text-white mb-4">How it works</h2>
            <div class="flex items-start gap-3 mb-4"><span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-black" style="color: var(--accent-primary); background: color-mix(in srgb, var(--accent-primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--accent-primary) 45%, transparent);">1</span><p class="text-sm text-zinc-300 pt-1 leading-relaxed">Share your code with friends.</p></div>
            <div class="flex items-start gap-3 mb-4"><span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-black" style="color: var(--accent-primary); background: color-mix(in srgb, var(--accent-primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--accent-primary) 45%, transparent);">2</span><p class="text-sm text-zinc-300 pt-1 leading-relaxed">They sign up and type your code: they get {{ $inviteeCoins }} coins.</p></div>
            <div class="flex items-start gap-3"><span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-black" style="color: var(--accent-primary); background: color-mix(in srgb, var(--accent-primary) 14%, transparent); border: 1px solid color-mix(in srgb, var(--accent-primary) 45%, transparent);">3</span><p class="text-sm text-zinc-300 pt-1 leading-relaxed">You get {{ $inviterCoins }} coins for each friend.</p></div>
        </div>
        <div class="rounded-2xl p-6" style="background-color:#09090b;border:1px solid #18181b;">
            <h2 class="text-base font-bold text-white">Have an invite code?</h2>
            <p class="text-sm text-zinc-500 mt-3">Invite codes can only be used by new accounts.</p>
        </div>
    </div>
</div>
@endsection
