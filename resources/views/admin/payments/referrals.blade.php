@extends('layouts.admin')
@section('title', 'Invite Friends - ' . $appName)
@section('content')
@php
    $inviteEnabled = setting_bool('invite_enabled', true);
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">Invite Friends</span>
        <span class="hidden sm:inline">Invite Friends</span>
    </span>
</nav>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50">Invite Friends</h1>
            <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">Users share their code (shown in the app under Profile &rarr; Invite friends). A new user who types it gets welcome coins and the inviter gets a reward.</p>
        </div>
        @if($inviteEnabled)
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50"> On </span>
        @else
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700"> Off </span>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Invites (all time)</span>
                <div class="text-zinc-400 dark:text-zinc-500">
                    <i data-lucide="users" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ $stats['total'] }}</div>
            </div>
        </div>
        <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Invites (30 days)</span>
                <div class="text-zinc-400 dark:text-zinc-500">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ $stats['last30'] }}</div>
            </div>
        </div>
        <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Coins given (30 days)</span>
                <div class="text-zinc-400 dark:text-zinc-500">
                    <i data-lucide="coins" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ num($stats['coins30']) }}</div>
            </div>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-2">Inviters + new users</p>
        </div>
        <div class="linear-card linear-card-hover p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Active inviters (30 days)</span>
                <div class="text-zinc-400 dark:text-zinc-500">
                    <i data-lucide="share-2" class="w-4 h-4"></i>
                </div>
            </div>
            <div class="mt-4 flex items-baseline justify-between">
                <div class="text-2xl font-bold tracking-tight text-zinc-950 dark:text-zinc-50 tabular-nums">{{ $stats['active_inviters'] }}</div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 lg:col-span-5">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Settings</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Changes apply to the next invite.</p>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="{{ url('/payments/referrals') }}" class="space-y-5">
                    @csrf
                    @method('PUT')
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="enabled" value="1" class="mt-0.5 w-4 h-4 rounded" @checked($inviteEnabled)>
                        <span>
                            <span class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">Enable invites</span>
                            <span class="block text-xs text-zinc-500 dark:text-zinc-400">When off, the app hides the Invite friends screen.</span>
                        </span>
                    </label>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-zinc-900 dark:text-zinc-100 mb-1.5">Inviter gets</label>
                            <input name="inviter_coins" type="number" min="0" value="{{ setting('invite_inviter_coins', '50') }}" class="w-full h-9 px-3 bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-md text-sm text-zinc-900 dark:text-zinc-100 shadow-xs" required>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">coins per friend</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-900 dark:text-zinc-100 mb-1.5">New user gets</label>
                            <input name="invitee_coins" type="number" min="0" value="{{ setting('invite_invitee_coins', '30') }}" class="w-full h-9 px-3 bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-md text-sm text-zinc-900 dark:text-zinc-100 shadow-xs" required>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">welcome coins</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-900 dark:text-zinc-100 mb-1.5">Code accepted for</label>
                            <input name="redeem_days" type="number" min="1" max="365" value="{{ setting('invite_redeem_days', '7') }}" class="w-full h-9 px-3 bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-md text-sm text-zinc-900 dark:text-zinc-100 shadow-xs" required>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">days after sign-up</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-zinc-900 dark:text-zinc-100 mb-1.5">Paid invites per day</label>
                            <input name="daily_cap" type="number" min="0" max="1000" value="{{ setting('invite_daily_cap', '10') }}" class="w-full h-9 px-3 bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-md text-sm text-zinc-900 dark:text-zinc-100 shadow-xs" required>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">per inviter, 0 = no limit</p>
                        </div>
                    </div>
                    <div class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-zinc-900/50 p-3 text-xs text-zinc-600 dark:text-zinc-400 leading-relaxed">
                        <div class="font-medium text-zinc-900 dark:text-zinc-100 mb-1">Built-in protection</div>
                        Only accounts with a verified email can use a code, once, within the days above. Nobody can use their own code, accounts that share a phone cannot invite each other, and one phone can accept only one invite. After the daily limit the inviter is not paid, the friend still gets the welcome coins.
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Save settings</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 lg:col-span-7">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Top inviters</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Last 30 days</p>
                </div>
            </div>
            <div class="p-6">
                @if($topInviters->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                                <tr>
                                    <th class="py-3 px-3">Inviter</th>
                                    <th class="py-3 px-3 text-right">Invites</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-zinc-800">
                                @foreach($topInviters as $row)
                                    <tr>
                                        <td class="py-3 px-3 font-semibold text-slate-900 dark:text-zinc-100">{{ $row['user']?->name ?? 'Deleted user' }}</td>
                                        <td class="py-3 px-3 text-right text-slate-700 dark:text-zinc-300 font-mono">{{ $row['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 py-8 text-center">No invites yet.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Latest invites</h3>
            </div>
        </div>
        <div class="p-6">
            @if($latest->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                            <tr>
                                <th class="py-3 px-3">Inviter</th>
                                <th class="py-3 px-3">New user</th>
                                <th class="py-3 px-3">Code</th>
                                <th class="py-3 px-3 text-right">Coins</th>
                                <th class="py-3 px-3 text-right">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-zinc-800">
                            @foreach($latest as $invite)
                                <tr>
                                    <td class="py-3 px-3 font-semibold text-slate-900 dark:text-zinc-100">{{ $invite->inviter?->name ?? 'Deleted user' }}</td>
                                    <td class="py-3 px-3 text-slate-700 dark:text-zinc-300">{{ $invite->invitee?->name ?? 'Deleted user' }}</td>
                                    <td class="py-3 px-3 font-mono text-slate-700 dark:text-zinc-300">{{ $invite->code }}</td>
                                    <td class="py-3 px-3 text-right text-slate-700 dark:text-zinc-300 font-mono">{{ num($invite->inviter_coins + $invite->invitee_coins) }}</td>
                                    <td class="py-3 px-3 text-right text-slate-500 dark:text-zinc-400">{{ $invite->created_at?->format('Y-m-d H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-sm text-zinc-500 dark:text-zinc-400 py-8 text-center">No invites yet. They will appear here as soon as a new user types a code.</p>
            @endif
        </div>
    </div>
</div>
@endsection
