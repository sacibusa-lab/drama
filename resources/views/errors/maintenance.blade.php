<!DOCTYPE html>
<html lang="en" class="dark">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Maintenance - {{ setting('app_name','DrameReel') }}</title><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&family=Inter:wght@400;500&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('build/assets/app-Da3ahB-Z.css') }}"><style>body{font-family:'Inter',sans-serif;background:#030303}h1{font-family:'Outfit',sans-serif}</style></head>
<body class="antialiased min-h-screen flex items-center justify-center relative overflow-hidden">
    <div class="absolute -top-40 -left-40 w-96 h-96 rounded-full bg-rose-600/10 blur-[120px]"></div>
    <div class="max-w-md w-full px-6 text-center space-y-6 relative z-10">
        <div class="w-16 h-16 mx-auto rounded-full bg-zinc-950 border border-rose-500/30 flex items-center justify-center"><i data-lucide="wrench" class="w-7 h-7 text-rose-500"></i></div>
        <h1 class="text-3xl font-extrabold text-white">Under Maintenance</h1>
        <p class="text-sm text-zinc-400 leading-relaxed">We are performing scheduled maintenance and will be back shortly. Thank you for your patience.</p>
        <a href="{{ url('/login') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-rose-400 transition-colors"><i data-lucide="log-in" class="w-3.5 h-3.5"></i>Admin sign in</a>
    </div>
    <script src="{{ asset('js/lucide.min.js') }}"></script><script>lucide.createIcons();</script>
</body>
</html>
