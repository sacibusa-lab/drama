@extends('layouts.public')
@section('title', 'Earn rewards - ' . setting('app_name', 'DrameReel'))
@section('content')
@php
    $claimedDay = $todayCheckin ? (int) $todayCheckin->day : 0;
    $rewardShown = $todayCheckin ? ($schedule[$claimedDay] ?? $todayReward) : $todayReward;
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6 sm:space-y-8">

    <div class="rounded-2xl p-5 sm:p-7 flex flex-col sm:flex-row sm:items-center justify-between gap-5 shadow-2xl" style="background-color: #09090b; border: 1px solid #18181b;">
        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 text-white shadow-inner" style="background-color: #121215; border: 1px solid #1f1f25;">
                <i data-lucide="gift" class="w-6 h-6 text-zinc-100"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-white tracking-tight">Reward Center</h1>
                <p class="text-xs sm:text-sm text-zinc-400 mt-0.5">Claim daily check-in rewards, complete quests, and earn free coins.</p>
            </div>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <a
                href="{{ url('/wallet') }}"
                class="inline-flex items-center justify-center gap-2 bg-white hover:bg-zinc-200 text-zinc-950 text-xs sm:text-sm font-extrabold px-5 py-2.5 rounded-xl transition-all shadow-lg hover:shadow-white/10 active:scale-95 shrink-0"
            >
                <i data-lucide="wallet" class="w-4 h-4 text-zinc-950"></i>
                <span>Top Up Coins</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
        <div class="rounded-2xl p-5 relative overflow-hidden transition shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="flex items-center justify-between text-zinc-400">
                <span class="text-[11px] font-bold tracking-wider uppercase">MY COINS BALANCE</span>
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="coins" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-3xl sm:text-4xl font-extrabold text-white mt-3 leading-none">{{ num($user->coins) }}</div>
            <p class="text-xs text-zinc-400 mt-2 font-medium">Available coins in your wallet</p>
        </div>

        <div class="rounded-2xl p-5 relative overflow-hidden transition shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="flex items-center justify-between text-zinc-400">
                <span class="text-[11px] font-bold tracking-wider uppercase">ACTIVE STREAK</span>
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-orange-400" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="flame" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-3xl sm:text-4xl font-extrabold text-white mt-3 leading-none flex items-baseline gap-1.5">
                <span>{{ $streak }}</span>
                <span class="text-sm font-semibold text-zinc-400">Days</span>
            </div>
            <p class="text-xs text-zinc-400 mt-2 font-medium">Consecutive daily check-ins</p>
        </div>

        <div class="rounded-2xl p-5 relative overflow-hidden transition shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="flex items-center justify-between text-zinc-400">
                <span class="text-[11px] font-bold tracking-wider uppercase">TODAY&#039;S REWARD</span>
                <div class="w-7 h-7 rounded-lg flex items-center justify-center text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                </div>
            </div>
            <div class="text-3xl sm:text-4xl font-extrabold text-white mt-3 leading-none">
                +{{ $rewardShown }}
            </div>
            <p class="text-xs text-zinc-400 mt-2 font-medium">
                {{ $todayCheckin ? 'Claimed today' : 'Ready to claim now' }}
            </p>
        </div>
    </div>

    <div class="rounded-2xl p-5 sm:p-7 shadow-2xl space-y-6" style="background-color: #09090b; border: 1px solid #18181b;">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-zinc-800/80">
            <div>
                <h2 class="text-lg font-bold text-white tracking-tight">7-Day Check-in Schedule</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Log in every day to claim increasing coin rewards.</p>
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-bold text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                <i data-lucide="calendar" class="w-3.5 h-3.5 text-zinc-400"></i>
                <span>Resets every 7 days</span>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
            @for($d = 1; $d <= 7; $d++)
                @php
                    $isClaimed = $claimedDay >= $d;
                    $isToday = !$todayCheckin && $nextDay === $d;
                @endphp
                @if($isToday)
                <div class="rounded-xl p-3.5 flex flex-col items-center justify-between min-h-[105px] text-center transition shadow-lg relative" style="background-color: #18181f; border: 1.5px solid #3f3f46;">
                    <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-md bg-white text-zinc-950">Today</span>
                    <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-white my-1">
                        <i data-lucide="coins" class="w-4 h-4 text-white"></i>
                    </div>
                    <span class="text-sm font-extrabold text-white">+{{ $schedule[$d] }}</span>
                </div>
                @elseif($isClaimed)
                <div class="rounded-xl p-3.5 flex flex-col items-center justify-between min-h-[105px] text-center transition shadow-lg relative" style="background-color: #18181f; border: 1.5px solid #3f3f46;">
                    <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-md bg-white text-zinc-950">{{ $d === $claimedDay ? 'Today' : 'Day ' . $d }}</span>
                    <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-white my-1">
                        <i data-lucide="check" class="w-4 h-4 text-white"></i>
                    </div>
                    <span class="text-sm font-extrabold text-white">+{{ $schedule[$d] }}</span>
                </div>
                @else
                <div class="rounded-xl p-3.5 flex flex-col items-center justify-between min-h-[105px] text-center transition" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <span class="text-[11px] font-bold text-zinc-400 uppercase flex items-center gap-1">
                        <span>Day {{ $d }}</span>
                        @if($d === 7)
                        <span class="text-amber-400 text-[10px]">★</span>
                        @endif
                    </span>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-zinc-500 my-1" style="background-color: #0d0d10;">
                        <i data-lucide="lock" class="w-3.5 h-3.5"></i>
                    </div>
                    <span class="text-xs font-bold text-zinc-300">+{{ $schedule[$d] }}</span>
                </div>
                @endif
            @endfor
        </div>

        <div class="pt-4 border-t border-zinc-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="zap" class="w-4.5 h-4.5"></i>
                </div>
                <div>
                    <div class="text-xs font-bold text-white">
                        {{ $todayCheckin ? 'Already claimed today.' : 'Claim daily check-in coins. (+' . $todayReward . ')' }}
                    </div>
                    <div class="text-[11px] text-zinc-400 mt-0.5">
                        Don’t break your streak!
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ url('/rewards/checkin') }}" class="shrink-0">
                @csrf
                <input type="hidden" name="platform" value="web">
                <button
                    type="submit"
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 text-xs sm:text-sm font-extrabold px-6 py-3 rounded-xl transition-all active:scale-95 shadow-md disabled:opacity-60 disabled:pointer-events-none
                    bg-white hover:bg-zinc-200 text-zinc-950 hover:shadow-white/10"
                    @disabled($todayCheckin)
                >
                    <i data-lucide="gift" class="w-4 h-4 text-zinc-950"></i>
                    <span>{{ $todayCheckin ? 'Come back tomorrow for more rewards' : 'Claim Today’s Reward (+' . $todayReward . ')' }}</span>
                </button>
            </form>
        </div>
    </div>

    <div class="space-y-4">
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                    <i data-lucide="list-todo" class="w-4.5 h-4.5 text-zinc-200"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-white tracking-tight">Daily Tasks</h2>
                    <p class="text-xs text-zinc-400">Complete activities to earn extra coin bonuses.</p>
                </div>
            </div>
        </div>

        @if($tasks->isEmpty())
        <div class="rounded-2xl p-8 text-center shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center mx-auto mb-3 text-zinc-400" style="background-color: #121215; border: 1px solid #1f1f25;">
                <i data-lucide="check-circle" class="w-5 h-5 text-zinc-300"></i>
            </div>
            <h3 class="text-sm font-bold text-white">No active tasks right now</h3>
            <p class="text-xs text-zinc-400 mt-1 max-w-sm mx-auto leading-relaxed">
                You’re all caught up! Check back tomorrow or check in daily to keep your streak.
            </p>
        </div>
        @else
        <div class="space-y-2.5">
            @foreach($tasks as $task)
            <div class="flex items-center justify-between gap-4 rounded-2xl p-4 shadow-xl" style="background-color: #09090b; border: 1px solid #18181b;">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-xl flex items-center justify-center text-zinc-300" style="background-color: #121215; border: 1px solid #1f1f25;">
                        <i data-lucide="{{ $task->type === 'link' ? 'external-link' : 'play-circle' }}" class="w-4 h-4"></i>
                    </span>
                    <div>
                        <div class="text-sm font-semibold text-white">{{ $task->title }}</div>
                        <div class="text-[11px] text-zinc-400">{{ ucfirst($task->type) }} task · +{{ $task->reward_coins }} coins</div>
                    </div>
                </div>
                <form method="POST" action="{{ url('/rewards/tasks/' . $task->id . '/complete') }}">
                    @csrf
                    <button class="inline-flex items-center justify-center gap-2 bg-white hover:bg-zinc-200 text-zinc-950 text-xs font-extrabold px-4 py-2 rounded-xl transition-all active:scale-95 shadow-md">Complete</button>
                </form>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
