@extends('layouts.public')
@section('title', 'Advertise with ' . $appName)
@section('content')
<div class="site-container py-10 space-y-10 max-w-5xl">
    <header class="space-y-3">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/30 bg-amber-400/10 px-3 py-1 text-[11px] font-bold uppercase tracking-wide text-amber-300"><i data-lucide="megaphone" class="w-3.5 h-3.5"></i>Advertise</span>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">Advertise on {{ $appName }}</h1>
        <p class="text-sm text-zinc-400 max-w-2xl leading-relaxed">{{ $intro }}</p>
    </header>

    <section class="grid gap-4 md:grid-cols-2">
        @foreach($packages as $package)
        <div class="rounded-2xl border border-white/10 bg-zinc-950/60 p-5 flex flex-col gap-3">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-white">{{ $package['name'] }}</h2>
                    @if($package['placement'] !== '')
                    <p class="text-[11px] uppercase tracking-wide text-amber-300/90 font-semibold mt-0.5">{{ $package['placement'] }}</p>
                    @endif
                </div>
                <div class="text-right shrink-0">
                    <div class="text-lg font-extrabold text-white">{{ money($package['price']) }}</div>
                    <div class="text-[11px] text-zinc-500">{{ $package['days'] }} {{ $package['days'] === 1 ? 'day' : 'days' }}</div>
                </div>
            </div>
            @if($package['note'] !== '')
            <p class="text-xs text-zinc-400 leading-relaxed">{{ $package['note'] }}</p>
            @endif
            <a href="#book" data-package="{{ $package['key'] }}" class="advertise-pick mt-auto inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-bold text-white" style="background: linear-gradient(135deg, var(--accent-primary, #e11d48), var(--primary-color-to, #f97316));">
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>Book this spot
            </a>
        </div>
        @endforeach
    </section>

    <section id="book" class="rounded-2xl border border-white/10 bg-zinc-950/60 p-6">
        <h2 class="text-lg font-bold text-white">Book a placement</h2>
        <p class="mt-1 text-xs text-zinc-400">Pay securely online — your slot is reserved as soon as the payment is confirmed and we contact you to go live.</p>

        @auth
        <form method="POST" action="{{ url('/advertise') }}" class="mt-5 grid gap-4 md:grid-cols-2">
            @csrf
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wide text-zinc-400 mb-1.5">Your name</label>
                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required maxlength="120" class="w-full rounded-xl border border-white/10 bg-zinc-900 px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:border-rose-500" />
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wide text-zinc-400 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="190" class="w-full rounded-xl border border-white/10 bg-zinc-900 px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:border-rose-500" />
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wide text-zinc-400 mb-1.5">Company / brand</label>
                <input type="text" name="company" value="{{ old('company') }}" maxlength="120" class="w-full rounded-xl border border-white/10 bg-zinc-900 px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:border-rose-500" />
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wide text-zinc-400 mb-1.5">Package</label>
                <select name="package" required class="w-full rounded-xl border border-white/10 bg-zinc-900 px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:border-rose-500">
                    @foreach($packages as $package)
                    <option value="{{ $package['key'] }}" @selected(old('package') === $package['key'])>{{ $package['name'] }} — {{ money($package['price']) }} / {{ $package['days'] }}d</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wide text-zinc-400 mb-1.5">Creative / notes (optional)</label>
                <textarea name="note" rows="3" maxlength="1000" placeholder="Banner link, target URL, preferred start date…" class="w-full rounded-xl border border-white/10 bg-zinc-900 px-3.5 py-2.5 text-sm text-zinc-100 focus:outline-none focus:border-rose-500">{{ old('note') }}</textarea>
            </div>
            <div class="md:col-span-2 flex flex-wrap items-center gap-3">
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-sm font-bold text-white" style="background: linear-gradient(135deg, var(--accent-primary, #e11d48), var(--primary-color-to, #f97316));">
                    <i data-lucide="credit-card" class="w-4 h-4"></i>Continue to payment
                </button>
                <a href="mailto:{{ $supportEmail }}" class="text-xs font-semibold text-zinc-400 hover:text-white">or email {{ $supportEmail }}</a>
            </div>
        </form>
        @else
        <div class="mt-5 flex flex-wrap items-center gap-3">
            <a href="{{ url('/login?redirect=' . urlencode('/advertise')) }}" class="inline-flex items-center gap-2 rounded-xl px-6 py-3 text-sm font-bold text-white" style="background: linear-gradient(135deg, var(--accent-primary, #e11d48), var(--primary-color-to, #f97316));">
                <i data-lucide="log-in" class="w-4 h-4"></i>Sign in to book
            </a>
            <a href="{{ url('/register') }}" class="text-xs font-semibold text-zinc-400 hover:text-white">Create an account</a>
        </div>
        @endauth
    </section>
</div>
@endsection
@section('scripts')
<script>
    document.querySelectorAll('.advertise-pick').forEach(function (link) {
        link.addEventListener('click', function () {
            var select = document.querySelector('select[name="package"]');
            if (select) { select.value = link.getAttribute('data-package'); }
        });
    });
</script>
@endsection
