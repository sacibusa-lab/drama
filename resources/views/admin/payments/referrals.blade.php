@extends('layouts.admin')
@section('title', 'Invite Friends - ' . $appName)
@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Invite Friends</div>
        <div class="flex items-center gap-2"><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Invite Friends</h1><span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ setting('invite_enabled', '1') ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' }}">{{ setting('invite_enabled', '1') ? 'On' : 'Off' }}</span></div>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Users share their code (shown in the app under Profile → Invite friends). A new user who types it gets welcome coins and the inviter gets a reward.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Invites (all time)</div><div class="text-2xl font-bold mt-1">{{ $stats['total'] }}</div></div>
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Invites (30 days)</div><div class="text-2xl font-bold mt-1">{{ $stats['last30'] }}</div></div>
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Coins given (30 days)</div><div class="text-2xl font-bold mt-1">{{ num($stats['coins30']) }}</div><div class="text-[11px] text-slate-500 mt-1">Inviters + new users</div></div>
        <div class="rounded-2xl bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 p-4"><div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Active inviters (30 days)</div><div class="text-2xl font-bold mt-1">{{ $stats['active_inviters'] }}</div></div>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
        <div><h2 class="text-sm font-bold">Settings</h2><p class="text-xs text-slate-500 mt-1">Changes apply to the next invite.</p></div>
        <form method="POST" action="{{ url('/payments/referrals') }}" class="space-y-4">@csrf @method('PUT')
            <input type="hidden" name="enabled" value="0">
            <label class="flex items-center justify-between gap-4"><span><span class="block text-sm font-semibold">Enable invites</span><span class="block text-xs text-slate-500">When off, the app hides the Invite friends screen.</span></span><input type="checkbox" name="enabled" value="1" {{ setting('invite_enabled', '1') ? 'checked' : '' }} class="rounded"></label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Inviter gets</label><div class="flex items-center gap-2"><input type="number" name="inviter_coins" min="0" value="{{ setting('invite_inviter_coins', '50') }}" class="w-28 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">coins per friend</span></div></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">New user gets</label><div class="flex items-center gap-2"><input type="number" name="invitee_coins" min="0" value="{{ setting('invite_invitee_coins', '30') }}" class="w-28 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">welcome coins</span></div></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Code accepted for</label><div class="flex items-center gap-2"><input type="number" name="redeem_days" min="0" value="{{ setting('invite_redeem_days', '7') }}" class="w-28 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">days after sign-up</span></div></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Paid invites per day</label><div class="flex items-center gap-2"><input type="number" name="daily_cap" min="0" value="{{ setting('invite_daily_cap', '10') }}" class="w-28 px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><span class="text-xs text-slate-500">per inviter, 0 = no limit</span></div></div>
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-4 text-xs text-slate-500"><div class="font-semibold text-slate-700 dark:text-zinc-300 mb-1">Built-in protection</div>Only accounts with a verified email can use a code, once, within the days above. Nobody can use their own code, accounts that share a phone cannot invite each other, and one phone can accept only one invite. After the daily limit the inviter is not paid, the friend still gets the welcome coins.</div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save settings</button></div>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5">
            <div class="flex items-center justify-between"><h2 class="text-sm font-bold">Top inviters</h2><span class="text-[11px] text-slate-400">Last 30 days</span></div>
            @if($topInviters->count() > 0)
            <div class="mt-3 divide-y divide-slate-100 dark:divide-zinc-800 text-xs">@foreach($topInviters as $row)<div class="py-2 flex items-center justify-between"><span>{{ $row['user']?->name ?? 'Deleted User' }}</span><span class="font-semibold">{{ $row['count'] }} invites</span></div>@endforeach</div>
            @else<div class="py-8 text-center text-xs text-slate-400">No invites yet.</div>@endif
        </div>
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5">
            <h2 class="text-sm font-bold">Latest invites</h2>
            @if($latest->count() > 0)
            <div class="mt-3 divide-y divide-slate-100 dark:divide-zinc-800 text-xs">@foreach($latest as $invite)<div class="py-2 flex items-center justify-between"><span>{{ $invite->inviter?->name }} → {{ $invite->invitee?->name }}</span><span class="text-slate-400">{{ $invite->created_at?->format('M d, Y H:i') }}</span></div>@endforeach</div>
            @else<div class="py-8 text-center text-xs text-slate-400">No invites yet. They will appear here as soon as a new user types a code.</div>@endif
        </div>
    </div>
</div>
@endsection
