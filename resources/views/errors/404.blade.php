<!DOCTYPE html>
<html lang="en" class="dark">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>404 Not Found - {{ setting('app_name','DrameReel') }}</title><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&family=Inter:wght@400;500&display=swap" rel="stylesheet"><link rel="stylesheet" href="{{ asset('build/assets/app-Da3ahB-Z.css') }}"><style>body{font-family:'Inter',sans-serif;background:#030303}h1{font-family:'Outfit',sans-serif}</style></head>
<body class="antialiased min-h-screen flex items-center justify-center relative overflow-hidden">
    <div class="absolute -top-40 -left-40 w-96 h-96 rounded-full bg-rose-600/10 blur-[120px]"></div>
    <div class="max-w-md w-full px-6 text-center space-y-6 relative z-10">
        <h1 class="text-6xl font-extrabold text-white">404</h1>
        <h2 class="text-lg font-bold text-rose-400">Page Not Found</h2>
        <p class="text-sm text-zinc-400">The page you are looking for could not be found or has been moved.</p>
        <a href="{{ url('/') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl text-sm font-bold text-white bg-rose-600 hover:bg-rose-700">Back to Home</a>
    </div>
</body>
</html>
