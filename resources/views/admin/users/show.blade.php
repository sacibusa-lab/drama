@extends('layouts.admin')
@section('title', $user->name . ' - ' . $appName)
@section('content')
<div class="max-w-6xl mx-auto space-y-6 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / <a href="{{ url('/users') }}" class="hover:text-indigo-600">Users</a> / {{ $user->name }}</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $user->name }}</h1></div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('/users') }}" class="inline-flex items-center gap-2 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to Users</a>
            <a href="{{ url('/users/' . $user->id . '/edit') }}" class="inline-flex items-center gap-2 rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4"><i data-lucide="edit-3" class="w-4 h-4"></i>Edit User</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 text-center space-y-3">
                <img src="{{ $user->avatar_url }}" class="w-24 h-24 rounded-full object-cover mx-auto border-4 border-white dark:border-zinc-800 shadow" alt="">
                <div><h2 class="text-lg font-bold text-slate-900 dark:text-zinc-100">{{ $user->name }}</h2><div class="text-xs font-mono text-slate-400">{{ $user->uid }}</div></div>
                <div class="flex flex-wrap items-center justify-center gap-1.5">
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ user_status_label($user) === 'Active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400' }}">{{ user_status_label($user) }}</span>
                    @if($user->isVip())<span class="rounded-full bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 px-2.5 py-1 text-[10px] font-bold">VIP: {{ $vipTx?->package_name ?: 'Active' }}</span>@endif
                    @if($user->id === 1)<span class="rounded-full bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 px-2.5 py-1 text-[10px] font-bold">Pinned Admin</span>@endif
                </div>
                <div class="text-xs text-slate-500">{{ $user->username ? '@' . $user->username : '—' }}</div>
                <div class="text-xs text-slate-600 dark:text-zinc-300">{{ $user->maskedEmail() }}</div>
                <div class="text-xs text-slate-500">{{ $user->role && $user->role !== 'user' ? ($role?->name ?? ucwords(str_replace('_', ' ', $user->role))) : 'User' }}</div>
                <div class="flex items-center justify-center gap-1.5 pt-1">
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50"><i data-lucide="mail" class="w-3 h-3"></i>{{ ucfirst($user->provider ?: 'email') }}</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400"><i data-lucide="monitor" class="w-3 h-3"></i>{{ $user->signup_source ?: 'Web' }}</span>
                </div>
            </div>

            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Account Metadata</h2>
                <div class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">System UID</span><span class="font-mono font-semibold">{{ $user->uid }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Assigned Role</span><span class="font-semibold">{{ $role?->name ?? ($user->role === 'user' ? 'User' : ucwords(str_replace('_', ' ', $user->role))) }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Full Name</span><span class="font-semibold">{{ $user->name }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Email Address</span><span class="font-semibold">{{ $user->maskedEmail() }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Phone Number</span><span class="font-semibold">{{ mask_phone($user->phone) }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Membership</span><span class="font-semibold">{{ $user->isVip() ? ($vipTx?->package_name ?: 'VIP') . ' • ' . user_status_label($user) : 'None' }}</span></div>
                    @if($user->isVip())<div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Membership Expires</span><span class="font-semibold text-right">{{ $user->vip_expires_at?->format('M d, Y • g:i A') }}<div class="text-[10px] text-slate-400 font-normal">{{ (int) now()->diffInDays($user->vip_expires_at) }} days left</div></span></div>@endif
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Email Verified</span><span class="font-semibold">{{ $user->email_verified_at ? 'Verified (' . $user->email_verified_at->format('M d, Y') . ')' : 'Not verified' }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Signup Provider</span><span class="font-semibold">{{ ucfirst($user->provider ?: 'email') }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Signup Source</span><span class="font-semibold">{{ $user->signup_source ?: 'Web' }}</span></div>
                    <div class="flex justify-between gap-3 py-2"><span class="text-slate-500">Joined Date</span><span class="font-semibold text-right">{{ $user->created_at?->format('Y-m-d H:i:s') }}<div class="text-[10px] text-slate-400 font-normal">{{ $user->created_at?->diffForHumans() }}</div></span></div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between"><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Recent Activity Timeline</h2><p class="text-xs text-slate-500 mt-1">Audit log history for actions performed by or on this account.</p></div><span class="rounded-full bg-slate-100 dark:bg-zinc-800 px-2.5 py-1 text-[10px] font-semibold">{{ $logCount }} Events</span></div>
                <div class="divide-y divide-slate-100 dark:divide-zinc-800 max-h-96 overflow-y-auto">
                    @forelse($logs as $log)
                    <div class="py-2.5 flex items-start justify-between gap-3 text-xs">
                        <div><div class="text-slate-700 dark:text-zinc-300">{{ $log->description }}</div><div class="text-[10px] text-slate-400 mt-0.5">Event: {{ $log->event }} • IP: {{ $log->ip_address ?: '—' }}</div></div>
                        <div class="text-[10px] text-slate-400 whitespace-nowrap">{{ $log->created_at?->diffForHumans() }}</div>
                    </div>
                    @empty
                    <div class="py-6 text-center text-xs text-slate-400">No activity recorded for this account yet.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between"><div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Membership Orders</h2><p class="text-xs text-slate-500 mt-1">Recent membership purchases for this user.</p></div><a href="{{ url('/payments/orders?search=' . urlencode($user->email)) }}" class="text-xs font-semibold text-indigo-600">Open in Orders</a></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase text-slate-400"><tr><th class="py-2 pr-3">Package</th><th class="py-2 pr-3">Duration</th><th class="py-2 pr-3">Provider</th><th class="py-2 pr-3">Status</th><th class="py-2 pr-3">Amount</th><th class="py-2">Created</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                            @forelse($orders as $order)
                            <tr><td class="py-2 pr-3"><div class="font-semibold">{{ $order->package_name ?: ucfirst($order->type) }}</div><div class="text-[10px] text-slate-400 font-mono">#{{ \Illuminate\Support\Str::limit($order->id, 10, '') }}</div></td><td class="py-2 pr-3">{{ is_array($order->payload) && !empty($order->payload['days']) ? $order->payload['days'] . ' Days' : '—' }}</td><td class="py-2 pr-3 capitalize">{{ $order->gateway ?: '—' }}</td><td class="py-2 pr-3"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $order->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($order->status === 'pending' ? 'bg-amber-50 text-amber-700' : 'bg-zinc-100 text-zinc-500') }}">{{ strtoupper($order->status) }}</span></td><td class="py-2 pr-3 font-semibold">{{ number_format((float) $order->amount, 2) }} {{ $order->currency }}</td><td class="py-2 text-slate-500">{{ $order->created_at?->format('Y-m-d H:i') }}</td></tr>
                            @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">No membership orders yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Devices</h2><p class="text-xs text-slate-500 mt-1">Registered devices for this user.</p></div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase text-slate-400"><tr><th class="py-2 pr-3">Platform</th><th class="py-2 pr-3">Device</th><th class="py-2 pr-3">Name</th><th class="py-2 pr-3">App</th><th class="py-2 pr-3">Physical</th><th class="py-2">Last Seen</th></tr></thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                            @forelse($devices as $device)
                            <tr><td class="py-2 pr-3">{{ $device->platform }}</td><td class="py-2 pr-3">{{ $device->device ?: '—' }}</td><td class="py-2 pr-3">{{ $device->name ?: '—' }}</td><td class="py-2 pr-3">{{ $device->app_version ?: '—' }}</td><td class="py-2 pr-3">{{ $device->is_physical ? 'Yes' : 'No' }}</td><td class="py-2 text-slate-500">{{ $device->last_seen_at?->format('Y-m-d H:i:s') }}</td></tr>
                            @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-400">No registered devices.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
