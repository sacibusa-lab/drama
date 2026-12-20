<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Forbidden - {{ setting('app_name','DrameReel') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('build/assets/app-Da3ahB-Z.css') }}">
    <style>body{font-family:'Inter',sans-serif;background:#030303}h1{font-family:'Outfit',sans-serif}</style>
</head>
<body class="antialiased min-h-screen flex items-center justify-center relative overflow-hidden select-none">
    <div class="absolute -top-40 -left-40 w-96 h-96 rounded-full bg-rose-600/10 blur-[120px] pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 rounded-full bg-indigo-600/10 blur-[120px] pointer-events-none"></div>
    <div class="max-w-md w-full px-6 text-center space-y-8 relative z-10">
        <div class="flex justify-center"><div class="relative"><div class="absolute inset-0 bg-rose-600/15 rounded-full blur-xl scale-125"></div><div class="w-16 h-16 rounded-full bg-zinc-950/80 border border-rose-500/30 flex items-center justify-center shadow-2xl relative"><svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg></div></div></div>
        <div class="space-y-3">
            <h1 class="text-5xl font-extrabold text-white tracking-tight">403</h1>
            <h2 class="text-lg font-bold text-rose-400">Access Restricted</h2>
            <p class="text-sm text-zinc-400 leading-relaxed">You do not have permission to access this area. If you believe this is a mistake, please contact support.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-3 justify-center pt-2">
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl text-sm font-bold text-white bg-rose-600 hover:bg-rose-700 transition-all">Back to Home</a>
            @guest<a href="{{ route('login') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl text-sm font-bold text-zinc-300 bg-zinc-900 border border-zinc-800 hover:bg-zinc-800 transition-all">Sign In</a>@endguest
        </div>
    </div>
</body>
</html>
