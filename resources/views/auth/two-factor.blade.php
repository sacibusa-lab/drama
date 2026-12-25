@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Two-Factor Authentication')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex items-center justify-center min-h-[60vh]">
    <div class="max-w-md w-full p-8 sm:p-10 bg-zinc-950/40 border border-zinc-900 rounded-3xl backdrop-blur-md space-y-6 shadow-2xl shadow-rose-950/5">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-xl bg-rose-600 flex items-center justify-center shadow-lg shadow-rose-600/30 mx-auto" style="background: var(--primary-gradient, var(--accent-primary));"><i data-lucide="shield-check" class="w-6 h-6 text-white"></i></div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight Outfit">Two-Factor Verification</h2>
            <p class="text-xs text-zinc-500 leading-relaxed font-light">Enter the 6-digit code from your authenticator app to finish signing in.</p>
        </div>
        <form method="POST" action="{{ url('/login/2fa') }}" class="space-y-4">
            @csrf
            <div class="space-y-1.5">
                <label for="code" class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Authentication code</label>
                <input id="code" type="text" name="code" value="{{ old('code') }}" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" placeholder="123456" required autofocus class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-sm tracking-[0.4em] text-center text-zinc-200 placeholder-zinc-600 focus:outline-none focus:ring-1 focus:ring-rose-500 focus:border-rose-500 transition-colors" />
            </div>
            <button type="submit" class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors shadow-lg shadow-rose-600/20 active:scale-98">Verify &amp; Sign In</button>
            <p class="text-center text-xs text-zinc-500"><a href="{{ url('/login') }}" class="text-rose-500 font-bold hover:underline">Back to sign in</a></p>
        </form>
    </div>
</div>
@endsection
