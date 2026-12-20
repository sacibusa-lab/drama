@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex items-center justify-center min-h-[60vh]">
    <div class="max-w-md w-full p-8 sm:p-10 bg-zinc-950/40 border border-zinc-900 rounded-3xl backdrop-blur-md space-y-6 shadow-2xl shadow-rose-950/5">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-xl bg-rose-600 flex items-center justify-center shadow-lg shadow-rose-600/30 mx-auto" style="background: var(--primary-gradient, var(--accent-primary));"><i data-lucide="lock-keyhole" class="w-6 h-6 text-white"></i></div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight Outfit">Reset Password</h2>
            <p class="text-xs text-zinc-500 leading-relaxed font-light">Enter the code and choose a new password.</p>
        </div>
        @if(session('demo_reset_code'))<div class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-xs font-semibold text-amber-200">Demo mode reset code: <strong class="font-mono">{{ session('demo_reset_code') }}</strong></div>@endif
        <form method="POST" action="{{ url('/reset-password') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5"><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Email Address</label><input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-xs text-zinc-200 focus:outline-none focus:ring-1 focus:ring-rose-500"></div>
            <div class="space-y-1.5"><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Reset Code</label><input type="text" name="code" required class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-xs text-zinc-200 focus:outline-none focus:ring-1 focus:ring-rose-500"></div>
            <div class="space-y-1.5"><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">New Password</label><input type="password" name="password" required class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-xs text-zinc-200 focus:outline-none focus:ring-1 focus:ring-rose-500"></div>
            <div class="space-y-1.5"><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Confirm Password</label><input type="password" name="password_confirmation" required class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-xs text-zinc-200 focus:outline-none focus:ring-1 focus:ring-rose-500"></div>
            <button type="submit" class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors shadow-lg shadow-rose-600/20">Update Password</button>
        </form>
    </div>
</div>
@endsection
