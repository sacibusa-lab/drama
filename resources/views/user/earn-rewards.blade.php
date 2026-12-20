@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container pt-8 sm:pt-10 pb-16 space-y-6 max-w-5xl">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ url('/my-account') }}" class="p-2 rounded-xl bg-zinc-900 border border-zinc-800 text-zinc-400 hover:text-white"><i data-lucide="chevron-left" class="w-4 h-4"></i></a>
            <div><h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Reward Center</h1><p class="text-xs text-zinc-500 mt-0.5">Claim daily check-in rewards, complete quests, and earn free coins.</p></div>
        </div>
        <a href="{{ url('/wallet') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-bold text-white" style="background: var(--accent-primary);"><i data-lucide="wallet" class="w-4 h-4"></i>Top Up Coins</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
        <div class="rounded-2xl p-5" style="background-color:#09090b;border:1px solid #18181b;">
            <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">MY COINS BALANCE</div>
            <div class="mt-2 flex items-center gap-2 text-3xl font-black text-amber-300"><span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-sm font-black text-amber-950" style="background:linear-gradient(180deg,#fde047,#f59e0b);">¢</span>{{ num($user->coins) }}</div>
            <div class="mt-1 text-xs text-zinc-400">Available coins in your wallet</div>
        </div>
        <div class="rounded-2xl p-5" style="background-color:#09090b;border:1px solid #18181b;">
            <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">ACTIVE STREAK</div>
            <div class="mt-2 flex items-baseline gap-2"><span class="text-3xl font-black text-white">{{ $streak }}</span><span class="text-xs text-zinc-400">Days</span></div>
            <div class="mt-1 text-xs text-zinc-400">Consecutive daily check-ins</div>
        </div>
        <div class="rounded-2xl p-5" style="background-color:#09090b;border:1px solid #18181b;">
            <div class="text-[10px] font-bold uppercase tracking-wider text-zinc-500">TODAY'S REWARD</div>
            <div class="mt-2 text-3xl font-black" style="color: var(--accent-primary);">+{{ $todayReward }}</div>
            <div class="mt-1 text-xs text-zinc-400">{{ $todayCheckin ? 'Claimed today' : 'Ready to claim now' }}</div>
        </div>
    </div>

    <div class="rounded-2xl p-6" style="background-color:#09090b;border:1px solid #18181b;">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
            <div><h2 class="text-lg font-bold text-white tracking-tight">7-Day Check-in Schedule</h2><p class="text-xs text-zinc-500 mt-1">Log in every day to claim increasing coin rewards.</p></div>
            <span class="text-[11px] font-semibold text-zinc-500">Resets every 7 days</span>
        </div>
        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2.5">
            @for($d = 1; $d <= 7; $d++)
            @php $isDone = $todayCheckin && $todayCheckin->day >= $d && $streak >= $d; $isToday = !$todayCheckin && $nextDay === $d; @endphp
            <div class="rounded-xl p-3 text-center border {{ $isDone ? 'border-emerald-500/30 bg-emerald-500/5' : ($isToday ? 'border-rose-500/40 bg-rose-500/5' : 'border-zinc-800 bg-zinc-900/40') }}">
                <div class="text-[11px] font-semibold text-zinc-400">{{ $isToday ? 'Today' : 'Day ' . $d }}</div>
                <div class="mt-2 text-lg font-black {{ $d === 7 ? 'text-amber-300' : 'text-white' }}">{{ $d === 7 ? '★' : '' }}+{{ $schedule[$d] }}</div>
                @if($isDone)<div class="mt-1 text-[10px] text-emerald-400 font-bold">Claimed</div>@elseif($isToday)<div class="mt-1 text-[10px] text-rose-400 font-bold">Today</div>@endif
            </div>
            @endfor
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
            <p class="text-xs text-zinc-400">{{ $todayCheckin ? 'Already claimed - come back tomorrow!' : 'Claim daily check-in coins. (+' . $todayReward . ')' }}</p>
            <form method="POST" action="{{ url('/rewards/checkin') }}">@csrf<input type="hidden" name="platform" value="web"><button type="submit" @disabled($todayCheckin) class="inline-flex items-center gap-2 rounded-full px-6 py-3 text-sm font-bold text-white disabled:opacity-50" style="background: var(--accent-primary);"><i data-lucide="gift" class="w-4 h-4"></i>{{ $todayCheckin ? "You've already claimed today's reward." : "Claim Today's Reward (+" . $todayReward . ')' }}</button></form>
        </div>
    </div>

    <div class="rounded-2xl p-6" style="background-color:#09090b;border:1px solid #18181b;">
        <h2 class="text-lg font-bold text-white tracking-tight">Daily Tasks</h2>
        <p class="text-xs text-zinc-500 mt-1 mb-5">Complete activities to earn extra coin bonuses.</p>
        @if($tasks->isEmpty())
            <div class="rounded-xl border border-zinc-800 bg-zinc-900/40 p-8 text-center">
                <div class="text-sm font-bold text-white">No active tasks right now</div>
                <p class="text-xs text-zinc-500 mt-1">You're all caught up! Check back tomorrow or check in daily to keep your streak.</p>
            </div>
        @else
            <div class="space-y-2.5">
                @foreach($tasks as $task)
                <div class="flex items-center justify-between gap-4 rounded-xl border border-zinc-800 bg-zinc-900/40 p-4">
                    <div class="flex items-center gap-3"><span class="w-9 h-9 rounded-lg bg-rose-500/10 text-rose-400 flex items-center justify-center"><i data-lucide="{{ $task->type === 'link' ? 'external-link' : 'play-circle' }}" class="w-4 h-4"></i></span><div><div class="text-sm font-semibold text-white">{{ $task->title }}</div><div class="text-[11px] text-zinc-500">{{ ucfirst($task->type) }} task · +{{ $task->reward_coins }} coins</div></div></div>
                    <form method="POST" action="{{ url('/rewards/tasks/' . $task->id . '/complete') }}">@csrf<button class="px-4 py-2 rounded-full text-xs font-bold text-white" style="background: var(--accent-primary);">Complete</button></form>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
