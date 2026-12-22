@extends('layouts.admin')
@section('title', $user->name . ' - ' . $appName)
@section('content')
@php
    $vipActive = $user->vip_expires_at && $user->vip_expires_at->isFuture();
    $vipPackageName = $vipTx?->package_name;
    $roleLabel = match ($user->role) {
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'moderator' => 'Moderator',
        default => 'Mobile User',
    };
    $statusLabel = user_status_label($user);
    $statusClass = match ($statusLabel) {
        'Active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50',
        'Banned' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800/50',
        'Pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/50',
        default => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700',
    };
    $provider = $user->provider ?: 'email';
    $source = $user->signup_source ?: 'Web';
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <a href="{{ url('/users') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Users</a>
    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
    <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
        <span class="sm:hidden">{{ $user->name }}</span>
        <span class="hidden sm:inline">{{ $user->name }}</span>
    </span>
</nav>
<div class="space-y-6 w-full max-w-none">
    <!-- User Header Profile Card -->
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 p-5 sm:p-6">
        <div class="p-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 w-full min-w-0">
                    <img src="{{ $user->avatar_url }}" class="w-20 h-20 shrink-0 rounded-full object-cover border-2 border-slate-200 dark:border-zinc-700 shadow-sm" />
                    <div class="min-w-0 flex-1 w-full text-center sm:text-left">
                        <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-3 w-full justify-center sm:justify-start flex-wrap">
                            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100 truncate max-w-full">{{ $user->name }}</h1>
                            <div class="flex flex-wrap gap-2 justify-center sm:justify-start items-center">
                                <span class="font-mono text-[10px] sm:text-xs font-bold px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 truncate">{{ $user->uid }}</span>
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $statusClass }}"> {{ $statusLabel }} </span>
                                @if($vipActive)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/50">
                                    <i data-lucide="crown" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
                                    <span class="truncate">VIP: {{ $vipPackageName ?: 'Member' }}</span>
                                </span>
                                @endif
                            </div>
                        </div>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-zinc-400 mt-1 truncate max-w-full">
                            <span>{{ '@' . $user->username }}</span> &bull; <span>@if(email_visible($user))<a href="mailto:{{ $user->email }}">{{ $user->email }}</a>@else{{ $user->maskedEmail() }}@endif</span>
                        </p>
                        <div class="flex flex-wrap items-center gap-2 mt-3 justify-center sm:justify-start">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] sm:text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                                <i data-lucide="coins" class="w-3.5 h-3.5 text-amber-500"></i>
                                <span>Coins: {{ num($user->coins) }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50 text-[10px] sm:text-[11px]">
                                <i data-lucide="shield-check" class="w-3 h-3 sm:w-3.5 sm:h-3.5 mr-0.5 sm:mr-1"></i> Mobile User </span>
                            @if($provider === 'google')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50 text-[10px] sm:text-[11px]">
                                <i data-lucide="key" class="w-3 h-3 sm:w-3.5 sm:h-3.5 mr-0.5 sm:mr-1"></i> Google </span>
                            @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50 border-transparent text-[10px] sm:text-[11px]">
                                <i data-lucide="mail" class="w-3 h-3 sm:w-3.5 sm:h-3.5 mr-0.5 sm:mr-1"></i> Email </span>
                            @endif
                            @if(strtolower($source) === 'app')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-400 border-violet-200 dark:border-violet-800/50 text-[10px] sm:text-[11px]">
                                <i data-lucide="smartphone" class="w-3 h-3 sm:w-3.5 sm:h-3.5 mr-0.5 sm:mr-1"></i> App </span>
                            @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400 border-sky-200 dark:border-sky-800/50 text-[10px] sm:text-[11px]">
                                <i data-lucide="monitor" class="w-3 h-3 sm:w-3.5 sm:h-3.5 mr-0.5 sm:mr-1"></i> Web </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 w-full md:w-auto justify-center sm:justify-start md:justify-end">
                    <form method="POST" action="{{ url('/users/' . $user->id . '/toggle-ban') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-red-600 hover:bg-red-600/90 text-white shadow-xs dark:bg-red-700 dark:hover:bg-red-700/90 w-full sm:w-auto justify-center">
                            <i data-lucide="user-x" class="w-4 h-4"></i>
                            <span>Ban Account</span>
                        </button>
                    </form>
                    @if($vipActive)
                    <form method="POST" action="{{ url('/users/' . $user->id . '/revoke-vip') }}" class="inline revoke-vip-form-{{ $user->id }}">
                        @csrf
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-red-600 hover:bg-red-600/90 text-white shadow-xs dark:bg-red-700 dark:hover:bg-red-700/90 w-full sm:w-auto justify-center" onclick="confirmRevokeVip({{ $user->id }}, '{{ str_replace("'", "\\'", $user->name) }}')">
                            <i data-lucide="crown" class="w-4 h-4"></i>
                            <span>Revoke VIP</span>
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <!-- Details & Activity Timeline Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Metadata Info Panel -->
        <div class="space-y-6">
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Account Metadata</h3>
                    </div>
                </div>
                <div class="p-6">
                    <dl class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">System UID</dt>
                            <dd class="font-mono font-bold text-indigo-600 dark:text-indigo-400 text-right min-w-0">{{ $user->uid }}</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Assigned Role</dt>
                            <dd class="font-semibold text-slate-900 dark:text-zinc-100 text-right min-w-0">{{ $roleLabel }}</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Full Name</dt>
                            <dd class="font-semibold text-slate-900 dark:text-zinc-100 text-right min-w-0">{{ $user->name }}</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Email Address</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">
                                <span class="break-all">@if(email_visible($user))<a href="mailto:{{ $user->email }}">{{ $user->email }}</a>@else{{ $user->maskedEmail() }}@endif</span>
                            </dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Phone Number</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">
                                @if($user->phone)
                                <span class="font-mono font-semibold">{{ mask_phone($user->phone) }}</span>
                                @else
                                <span class="text-slate-400 dark:text-zinc-500">Not provided</span>
                                @endif
                            </dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Coins Wallet</dt>
                            <dd class="font-bold text-amber-600 dark:text-amber-400 text-right min-w-0">🪙 {{ num($user->coins) }} Coins</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Membership</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">
                                @if($vipActive)
                                <span class="font-semibold">{{ $vipPackageName ?: 'VIP' }}</span>
                                <span class="text-slate-400 dark:text-zinc-500">•</span>
                                <span class="text-amber-600 dark:text-amber-400 font-semibold">Active</span>
                                @else
                                <span class="text-slate-500 dark:text-zinc-400">None</span>
                                @endif
                            </dd>
                        </div>
                        @if($vipActive)
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Membership Expires</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0"> {{ $user->vip_expires_at->format('M j, Y') }} • {{ $user->vip_expires_at->format('h:i A') }} <span class="text-slate-400 dark:text-zinc-500">•</span>
                                <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ (int) round(now()->diffInDays($user->vip_expires_at)) }} days left</span>
                            </dd>
                        </div>
                        @endif
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium"> Email Verified </dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">
                                @if($user->email_verified_at)
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold inline-flex items-center gap-1">
                                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i> Verified ({{ $user->email_verified_at->format('M j, Y') }}) </span>
                                @else
                                <span class="text-amber-500 font-semibold">Unverified</span>
                                @endif
                            </dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Signup Provider</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">{{ ucfirst($provider) }}</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Signup Source</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">{{ ucfirst($source) }}</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Joined Date</dt>
                            <dd class="font-medium text-slate-900 dark:text-zinc-100 text-right min-w-0">{{ $user->created_at?->format('Y-m-d H:i:s') }} ({{ $user->created_at?->diffForHumans() }})</dd>
                        </div>
                        <div class="py-3 flex items-start justify-between gap-4">
                            <dt class="text-slate-500 dark:text-zinc-400 shrink-0 whitespace-nowrap font-medium">Total Activity Events</dt>
                            <dd class="font-bold text-slate-900 dark:text-zinc-100 text-right min-w-0">{{ $logCount }} Events</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
        <!-- Right Activity Timeline -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Recent Activity Timeline</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Audit log history for actions performed by or on this account.</p>
                    </div>
                </div>
                <div class="p-6">
                    @if($logs->isNotEmpty())
                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200 dark:before:bg-zinc-800">
                        @foreach($logs as $log)
                        <div class="relative group">
                            <div class="absolute -left-6 top-1 w-3 h-3 rounded-full bg-indigo-500 ring-4 ring-white dark:ring-zinc-900"></div>
                            <div class="text-xs font-bold text-slate-900 dark:text-zinc-100">{{ $log->description }}</div>
                            <div class="text-[11px] text-slate-500 dark:text-zinc-400 mt-0.5">Event: <span class="font-mono text-indigo-500">{{ $log->event }}</span> &bull; IP: {{ mask_ip($log->ip_address) }} &bull; {{ $log->created_at?->diffForHumans() }}</div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center py-8 text-xs text-slate-400 dark:text-zinc-500">No activity recorded yet.</div>
                    @endif
                </div>
            </div>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Membership Orders</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Recent membership purchases for this user.</p>
                    </div>
                </div>
                <div class="p-6">
                    <div class="flex items-center justify-end mb-4">
                        <a href="{{ url('/payments/orders?search=' . $user->uid) }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-900 dark:text-zinc-50 shadow-xs">
                            <i data-lucide="search" class="w-4 h-4"></i>
                            <span>Open in Orders</span>
                        </a>
                    </div>
                    @if($orders->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="text-left text-slate-500 dark:text-zinc-400">
                                    <th class="py-2 pr-4 font-semibold">Package</th>
                                    <th class="py-2 pr-4 font-semibold">Duration</th>
                                    <th class="py-2 pr-4 font-semibold">Provider</th>
                                    <th class="py-2 pr-4 font-semibold">Status</th>
                                    <th class="py-2 pr-4 font-semibold">Amount</th>
                                    <th class="py-2 font-semibold">Created</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                                @foreach($orders as $order)
                                @php
                                    $orderStatus = strtoupper((string) $order->status);
                                    $orderStatusClass = match (strtolower((string) $order->status)) {
                                        'paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50',
                                        'failed' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800/50',
                                        'pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/50',
                                        default => 'bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50 border-transparent',
                                    };
                                @endphp
                                <tr>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100 font-semibold"> {{ $order->package_name }} <span class="text-slate-400 dark:text-zinc-500 font-mono">#{{ substr((string) $order->id, 0, 8) }}</span>
                                    </td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100"> {{ (int) ($membershipDays[$order->package_id] ?? 0) }} Days </td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100"> {{ $order->gateway }} </td>
                                    <td class="py-3 pr-4">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $orderStatusClass }}"> {{ $orderStatus }} </span>
                                    </td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100 font-semibold"> {{ number_format((float) $order->amount, 2) }} {{ $order->currency }} </td>
                                    <td class="py-3 text-slate-900 dark:text-zinc-100"> {{ $order->created_at?->format('Y-m-d H:i') }} </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-8 text-xs text-slate-400 dark:text-zinc-500">No membership orders found.</div>
                    @endif
                </div>
            </div>
            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                <div class="px-6 pt-6 flex items-start justify-between gap-4">
                    <div class="space-y-1.5">
                        <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Devices</h3>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Registered devices for this user.</p>
                    </div>
                </div>
                <div class="p-6">
                    @if($devices->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead>
                                <tr class="text-left text-slate-500 dark:text-zinc-400">
                                    <th class="py-2 pr-4 font-semibold">Platform</th>
                                    <th class="py-2 pr-4 font-semibold">Device</th>
                                    <th class="py-2 pr-4 font-semibold">Name</th>
                                    <th class="py-2 pr-4 font-semibold">App</th>
                                    <th class="py-2 pr-4 font-semibold">Physical</th>
                                    <th class="py-2 font-semibold">Last Seen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                                @foreach($devices as $device)
                                <tr>
                                    <td class="py-3 pr-4 font-mono text-indigo-600 dark:text-indigo-400">{{ $device->platform }}</td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100"> {{ $device->device }} </td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100">{{ $device->name }}</td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100"> {{ $device->app_version }} </td>
                                    <td class="py-3 pr-4 text-slate-900 dark:text-zinc-100"> {{ $device->is_physical ? 'Yes' : 'No' }} </td>
                                    <td class="py-3 text-slate-900 dark:text-zinc-100"> {{ $device->last_seen_at?->format('Y-m-d H:i:s') }} </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center py-8 text-xs text-slate-400 dark:text-zinc-500">No devices registered yet.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function confirmRevokeVip(id, name) {
        Swal.fire({
            title: 'Revoke VIP?',
            text: `You are about to revoke VIP membership for "${name}".`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, revoke',
            cancelButtonText: 'Cancel',
            background: document.documentElement.classList.contains('dark') ? '#18181b' : '#ffffff',
            color: document.documentElement.classList.contains('dark') ? '#f4f4f5' : '#18181b'
        }).then((result) => {
            if (result.isConfirmed) {
                document.querySelector(`.revoke-vip-form-${id}`).submit();
            }
        });
    }
</script>
@endsection
