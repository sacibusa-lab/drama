@extends('layouts.admin')
@section('title', 'Profile Settings - ' . $appName)
@section('content')
<div class="max-w-3xl space-y-6">
    <div><div class="text-xs text-slate-500 mb-1">Home / Profile Settings</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Profile Settings</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage your personal profile, avatar, and security settings.</p></div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl p-6">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Profile Information</h2><p class="text-xs text-slate-500 mt-1 mb-5">Update your account details and profile photo.</p>
        <form method="POST" action="{{ url('/profile') }}" enctype="multipart/form-data" class="space-y-4">@csrf
            <div class="flex items-center gap-4"><img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full object-cover border border-zinc-200 dark:border-zinc-700" alt=""><div><label class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-zinc-100 dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 text-xs font-semibold cursor-pointer"><i data-lucide="upload" class="w-4 h-4"></i>Change Avatar<input type="file" name="avatar" accept="image/*" class="hidden"></label><p class="text-[10px] text-slate-500 mt-1">JPG, PNG, or WEBP up to 2MB.</p></div></div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Full Name</label><input name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Username</label><input name="username" value="{{ old('username', $user->username) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Email Address</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Phone Number</label><input name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Save Changes</button>
        </form>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl p-6">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Security &amp; Password</h2><p class="text-xs text-slate-500 mt-1 mb-5">Ensure your account is using a long and secure password.</p>
        <form method="POST" action="{{ url('/profile/password') }}" class="space-y-4">@csrf
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Current Password</label><input type="password" name="current_password" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
            <div class="grid sm:grid-cols-2 gap-4"><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">New Password</label><input type="password" name="password" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div><div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Confirm New Password</label><input type="password" name="password_confirmation" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div></div>
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Update Password</button>
        </form>
    </div>
</div>
@endsection
