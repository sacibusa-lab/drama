@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 flex items-center justify-center min-h-[60vh]">
    <div class="max-w-md w-full p-8 sm:p-10 bg-zinc-950/40 border border-zinc-900 rounded-3xl backdrop-blur-md space-y-6 shadow-2xl shadow-rose-950/5">
        <div class="text-center space-y-2">
            <div class="w-12 h-12 rounded-xl bg-rose-600 flex items-center justify-center shadow-lg shadow-rose-600/30 mx-auto" style="background: var(--primary-gradient, var(--accent-primary));"><i data-lucide="play" class="w-6 h-6 text-white fill-white"></i></div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight Outfit">Welcome Back</h2>
            <p class="text-xs text-zinc-500 leading-relaxed font-light">Sign in to your account to enjoy the full short-drama catalog.</p>
        </div>
        <a href="{{ url('/auth/google') . (request('redirect') ? '?redirect=' . urlencode(request('redirect')) : '') }}" class="w-full py-3 bg-white hover:bg-zinc-100 text-zinc-900 text-xs font-bold rounded-xl transition-colors shadow-lg shadow-white/10 active:scale-98 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.7 1.22 9.19 3.61l6.86-6.86C35.88 2.43 30.39 0 24 0 14.62 0 6.51 5.38 2.56 13.22l8.02 6.22C12.43 13.04 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.64-.15-3.21-.43-4.73H24v9.02h12.6c-.54 2.9-2.17 5.36-4.6 7.02l7.06 5.46C43.55 37.11 46.5 31.33 46.5 24.5z"/><path fill="#FBBC05" d="M10.58 28.22c-.48-1.43-.75-2.96-.75-4.52s.27-3.09.75-4.52l-8.02-6.22C.92 16.5 0 20.14 0 23.7c0 3.56.92 7.2 2.56 10.74l8.02-6.22z"/><path fill="#34A853" d="M24 48c6.39 0 11.88-2.11 15.84-5.71l-7.06-5.46c-1.96 1.32-4.47 2.1-8.78 2.1-6.26 0-11.57-3.54-13.42-8.44l-8.02 6.22C6.51 42.62 14.62 48 24 48z"/></svg>
            Continue with Google
        </a>
        <div class="flex items-center gap-3"><div class="flex-1 h-px bg-zinc-900"></div><div class="text-[10px] font-bold text-zinc-500 uppercase tracking-wider">or</div><div class="flex-1 h-px bg-zinc-900"></div></div>
        <form id="login-form" method="POST" action="{{ url('/login') }}" class="space-y-4">
            @csrf
            @if(request('redirect'))<input type="hidden" name="redirect" value="{{ request('redirect') }}">@endif
            <div class="space-y-1.5">
                <label for="email" class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Email Address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required autofocus class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-xs text-zinc-200 placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-rose-500 focus:border-rose-500 transition-colors" />
            </div>
            <div class="space-y-1.5">
                <label for="password" class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider">Password</label>
                <input id="password" type="password" name="password" placeholder="••••••••" required class="w-full px-3.5 py-2.5 bg-zinc-900 border border-zinc-800 rounded-xl text-xs text-zinc-200 placeholder-zinc-500 focus:outline-none focus:ring-1 focus:ring-rose-500 focus:border-rose-500 transition-colors" />
            </div>
            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-2 cursor-pointer select-none"><input type="checkbox" name="remember" class="w-4 h-4 rounded bg-zinc-900 border-zinc-800 text-rose-600 focus:ring-rose-500"><span class="text-xs text-zinc-400 font-medium">Remember Me</span></label>
                <a href="{{ url('/forgot-password') }}" class="text-xs text-rose-500 font-bold hover:underline transition-all">Forgot Password?</a>
            </div>
            <button type="submit" class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition-colors shadow-lg shadow-rose-600/20 active:scale-98">Sign In</button>
        </form>
        <p class="text-center text-xs text-zinc-500">Don't have an account yet? <a href="{{ url('/register') }}" class="text-rose-500 font-bold hover:underline">Create Account</a></p>
    </div>
</div>
@endsection
