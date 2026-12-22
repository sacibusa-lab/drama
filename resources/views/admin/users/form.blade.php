@extends('layouts.admin')
@section('title', ($user->exists ? 'Edit User' : 'Create User') . ' - ' . $appName)
@section('content')
@php
    $isEdit = $user->exists;
    $roleOptions = ['Super Admin' => 'super_admin', 'Admin' => 'admin', 'Moderator' => 'moderator'];
    $currentRole = array_search($user->role, $roleOptions, true) ?: '';
    $inputClass = 'w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500';
    $labelClass = 'block text-xs font-semibold text-slate-700 dark:text-zinc-300 mb-1.5 uppercase';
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
        <span class="sm:hidden">{{ $isEdit ? 'Edit User' : 'Create User' }}</span>
        <span class="hidden sm:inline">{{ $isEdit ? 'Edit User' : 'Create User' }}</span>
    </span>
</nav>
<div class="max-w-3xl">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100 mb-6">{{ $isEdit ? 'Edit User: ' . $user->name : 'Create New User' }}</h1>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="p-6">
            <form method="POST" action="{{ $isEdit ? url('/users/' . $user->id) : url('/users') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @if($isEdit)
                @method('PUT')
                @endif
                @if($isEdit)
                <div class="flex items-center justify-between pb-4 border-b border-slate-200 dark:border-zinc-800">
                    <div class="flex items-center gap-4">
                        <img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full object-cover border-2 border-indigo-500 shadow-sm" />
                        <div>
                            <div class="text-base font-bold text-slate-900 dark:text-zinc-100">{{ $user->name }}</div>
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">{{ $user->uid }}</span>
                            <div class="text-xs text-slate-500 dark:text-zinc-400 mt-1">@if(email_visible($user))<a href="mailto:{{ $user->email }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $user->email }}</a>@else{{ $user->maskedEmail() }}@endif</div>
                        </div>
                    </div>
                </div>
                @endif
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="{{ $labelClass }}">Full Name *</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Username</label>
                        <input type="text" name="username" value="{{ old('username', $user->username) }}" class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email', $isEdit ? (email_visible($user) ? $user->email : $user->maskedEmail()) : '') }}" required class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Phone Number</label>
                        <input type="text" name="phone" value="{{ old('phone', $isEdit && $user->phone ? mask_phone($user->phone) : '') }}" class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">{{ $isEdit ? 'Coins Wallet Balance 🪙' : 'Initial Coins Balance 🪙' }}</label>
                        <input type="number" name="coins_balance" value="{{ old('coins_balance', $isEdit ? (int) $user->coins : 50) }}" min="0" @if($isEdit) required @endif class="{{ str_replace(['text-slate-900', 'dark:text-zinc-100'], ['font-bold text-amber-600', 'dark:text-amber-400'], $inputClass) }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">{{ $isEdit ? 'New Password (leave blank to keep current)' : 'Password *' }}</label>
                        <input type="password" name="password" @if(!$isEdit) required @endif autocomplete="new-password" class="{{ $inputClass }}" />
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">{{ $isEdit ? 'Role' : 'Assign Role' }}</label>
                        <select name="role" class="{{ $inputClass }}">
                            <option value="">No Role Assigned</option>
                            @foreach($roleOptions as $label => $slug)
                            <option value="{{ $label }}" {{ $currentRole === $label ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Account Status</label>
                        <select name="status" class="{{ $inputClass }}">
                            @foreach(['active' => 'Active', 'inactive' => 'Inactive', 'banned' => 'Banned', 'pending' => 'Pending'] as $value => $label)
                            <option value="{{ $value }}" {{ $isEdit && $user->status === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">{{ $isEdit ? 'Change Avatar' : 'Profile Picture' }}</label>
                        <input type="file" name="avatar" accept="image/*" class="text-xs text-slate-500 dark:text-zinc-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400" />
                    </div>
                </div>
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200 dark:border-zinc-800">
                    <a href="{{ url('/users') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300"><span>Cancel</span></a>
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs"><i data-lucide="check" class="w-4 h-4"></i><span>{{ $isEdit ? 'Update User' : 'Create User' }}</span></button>
                </div>
            </form>
        </div>
    </div>
    @if($isEdit)
    <div class="mt-6">
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Manual VIP</h3>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Grant VIP membership manually without payment.</p>
                </div>
            </div>
            <div class="p-6">
                <div class="flex flex-wrap items-center gap-2 mb-4">
                    @if($vipActive)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/50">
                        <i data-lucide="crown" class="w-3.5 h-3.5"></i>
                        VIP: {{ $vipPackageName ?: 'Member' }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50">
                        Active
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50 border-transparent">
                        Expires: {{ $user->vip_expires_at?->format('Y-m-d H:i') }}
                    </span>
                    @else
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50 border-transparent">
                        No VIP
                    </span>
                    @endif
                    <a href="{{ url('/users/' . $user->id) }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-900 dark:text-zinc-50 shadow-xs"><i data-lucide="eye" class="w-4 h-4"></i><span>Open Profile</span></a>
                </div>
                <form method="POST" action="{{ url('/users/' . $user->id . '/grant-vip') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end grant-vip-form">
                    @csrf
                    <div class="md:col-span-2">
                        <label class="{{ $labelClass }}">VIP Package *</label>
                        <select name="membership_package_id" id="vip_package_select" class="{{ $inputClass }}" required>
                            <option value="" disabled selected>Select package...</option>
                            @foreach($vipPackages as $pkg)
                            <option value="{{ $pkg->id }}" data-duration="{{ (int) $pkg->days }}">{{ $pkg->name }} ({{ (int) $pkg->days }} days)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Days</label>
                        <input type="number" min="1" max="3650" name="days" id="vip_days_input" class="{{ $inputClass }}" placeholder="Auto" />
                    </div>
                    <div class="md:col-span-3 flex items-center justify-end gap-3 pt-2">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs grant-vip-btn" onclick="confirmGrantVip()"><i data-lucide="crown" class="w-4 h-4"></i><span>Grant VIP</span></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
    @if($isEdit)
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const vipPackageSelect = document.getElementById('vip_package_select');
        const vipDaysInput = document.getElementById('vip_days_input');

        if (vipPackageSelect && vipDaysInput) {
            vipPackageSelect.addEventListener('change', () => {
                const opt = vipPackageSelect.options[vipPackageSelect.selectedIndex];
                const d = Number(opt?.dataset?.duration || 0);
                if (!Number.isNaN(d) && d > 0 && (!vipDaysInput.value || Number(vipDaysInput.value) <= 0)) {
                    vipDaysInput.value = String(d);
                }
            });
        }

        function confirmGrantVip() {
            const form = document.querySelector('.grant-vip-form');
            const name = vipPackageSelect?.options[vipPackageSelect.selectedIndex]?.text || 'VIP';
            Swal.fire({
                title: 'Grant VIP?',
                text: `Apply "${name}" for this user now?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#18181b',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, grant',
                cancelButtonText: 'Cancel',
                background: document.documentElement.classList.contains('dark') ? '#18181b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f4f4f5' : '#18181b'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }
    </script>
    @endif
@endsection
