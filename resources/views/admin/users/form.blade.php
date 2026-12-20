@extends('layouts.admin')
@section('title', ($user->exists ? 'Edit User' : 'Create User') . ' - ' . $appName)
@section('content')
@php $isEdit = $user->exists; $packages = \App\Models\MembershipPackage::orderBy('duration_days')->get(); @endphp
<div class="max-w-3xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / <a href="{{ url('/users') }}" class="hover:text-indigo-600">Users</a> / {{ $isEdit ? 'Edit User' : 'Create User' }}</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $isEdit ? 'Edit User' : 'Create User' }}</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">{{ $isEdit ? 'Edit User: ' . $user->name : 'Create New User' }}</p>
    </div>

    @if($isEdit)
    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 flex flex-wrap items-center gap-4">
        <img src="{{ $user->avatar_url }}" class="w-14 h-14 rounded-full object-cover border border-slate-200 dark:border-zinc-700" alt="">
        <div class="flex-1 min-w-[180px]">
            <div class="font-bold text-slate-900 dark:text-zinc-100">{{ $user->name }}</div>
            <div class="text-xs text-slate-500 font-mono">{{ $user->uid }}</div>
            <div class="text-xs text-slate-400">{{ $user->maskedEmail() }} @if($user->isVip()) · <span class="text-amber-600 font-semibold">VIP until {{ $user->vip_expires_at?->format('M d, Y') }}</span> @endif</div>
        </div>
        <a href="{{ url('/users/' . $user->id) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-zinc-800 text-xs font-semibold">View Profile</a>
    </div>
    @endif

    <form method="POST" action="{{ $isEdit ? url('/users/' . $user->id) : url('/users') }}" enctype="multipart/form-data" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">
        @csrf @if($isEdit) @method('PUT') @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Full Name <span class="text-rose-500">*</span></label><input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Username</label><input type="text" name="username" value="{{ old('username', $user->username) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Email Address <span class="text-rose-500">*</span></label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Phone Number</label><input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">{{ $isEdit ? 'Coins Wallet Balance' : 'Initial Coins Balance' }} 🪙</label><input type="number" name="coins_balance" value="{{ old('coins_balance', $user->coins ?? 50) }}" min="0" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">{{ $isEdit ? 'New Password (leave blank to keep current)' : 'Password *' }}</label><input type="password" name="password" autocomplete="new-password" {{ $isEdit ? '' : 'required' }} class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">{{ $isEdit ? 'Role' : 'Assign Role' }}</label>
                <select name="role" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">
                    <option value="user" @selected(old('role', $user->role ?? 'user') === 'user' || !$user->role)>{{ $isEdit ? 'User' : 'No Role Assigned' }}</option>
                    @foreach($roles as $role)<option value="{{ $role->slug }}" @selected(old('role', $user->role) === $role->slug)>{{ $role->name }}</option>@endforeach
                </select>
            </div>
            @unless($isEdit)
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Account Status</label>
                <select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">
                    @foreach(['active'=>'Active','inactive'=>'Inactive','banned'=>'Banned','pending'=>'Pending'] as $v=>$l)<option value="{{ $v }}" @selected(old('status', $user->status ?? 'active') === $v)>{{ $l }}</option>@endforeach
                </select>
            </div>
            @endunless
        </div>
        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">{{ $isEdit ? 'Change Avatar' : 'Profile Picture' }}</label>
            <div class="flex items-center gap-4">
                <img src="{{ $user->avatar_url }}" class="w-12 h-12 rounded-full object-cover border border-slate-200 dark:border-zinc-700" alt="">
                <input type="file" name="avatar" accept="image/*" class="text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400">
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
            <a href="{{ url('/users') }}" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4 inline-flex items-center">Cancel</a>
            <button type="submit" class="rounded-md bg-zinc-900 hover:bg-zinc-900/90 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">{{ $isEdit ? 'Update User' : 'Create User' }}</button>
        </div>
    </form>

    @if($isEdit)
    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Manual VIP</h2>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Grant VIP membership manually without payment.</p>
        </div>
        @if($user->id === 1)
            <p class="text-xs text-amber-600 dark:text-amber-400 font-medium">Pinned admin account cannot have VIP modified.</p>
        @else
            <div class="text-xs text-slate-600 dark:text-zinc-300">Current status: @if($user->isVip())<span class="font-semibold text-emerald-600">VIP active until {{ $user->vip_expires_at?->format('M d, Y H:i') }}</span>@else<span class="text-slate-400">No active VIP membership</span>@endif</div>
            <form method="POST" action="{{ url('/users/' . $user->id . '/vip') }}" class="flex flex-wrap items-end gap-3" x-data="{ days: 30 }">
                @csrf
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">VIP Package</label><select id="vip_package_select" @change="const d = Number($event.target.selectedOptions[0].dataset.duration || 0); if (d > 0) days = d" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="">Custom days</option>@foreach($packages as $pkg)<option value="{{ $pkg->id }}" data-duration="{{ $pkg->days }}">{{ $pkg->name }} ({{ $pkg->days }} days)</option>@endforeach</select></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Days</label><input id="vip_days_input" type="number" name="days" min="1" x-model.number="days" class="w-28 px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
                <button type="submit" class="rounded-md bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium h-9 px-4">Grant VIP</button>
            </form>
            @if($user->isVip())
            <form method="POST" action="{{ url('/users/' . $user->id . '/vip/revoke') }}" onsubmit="return confirm('Revoke VIP membership for this user?')">@csrf<button type="submit" class="rounded-md bg-rose-600 hover:bg-rose-500 text-white text-sm font-medium h-9 px-4">Revoke VIP</button></form>
            @endif
        @endif
    </div>
    @endif
</div>
@endsection
