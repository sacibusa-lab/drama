@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container pt-6 sm:pt-10 pb-16 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4">
        <div class="flex items-center gap-2"><span class="w-1 h-5 rounded-full" style="background: var(--accent-primary);"></span><h1 class="text-base sm:text-xl font-bold tracking-tight text-white uppercase Outfit">Watch history</h1></div>
        <p class="text-xs text-zinc-500">Every series you started, newest first.</p>
    </div>
    @if($histories->isEmpty())
        <div class="py-20 text-center text-sm text-zinc-500">You haven't started watching any series yet.</div>
    @else
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 sm:gap-4 lg:gap-5">
        @foreach($histories as $h)
        @php
            $series = $h->series; $ep = $h->episode;
            $totalEps = $series ? $series->episodes()->count() : 0;
            $pct = $h->duration_ms > 0 ? min(100, round($h->progress_ms / $h->duration_ms * 100)) : 0;
        @endphp
        @if($series)
        <div class="group relative" x-data="{ gone: false }" x-show="!gone" x-transition.opacity>
            <a href="{{ url('/watch/' . $series->slug . '?episode=' . ($ep?->number ?? 1)) }}" class="block">
                <div class="relative aspect-[3/4] overflow-hidden rounded-xl bg-zinc-900 border border-zinc-800/80">
                    <img src="{{ $series->poster_url }}" alt="{{ $series->title }}" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/10 to-transparent"></div>
                    <div class="absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity"><span class="w-12 h-12 rounded-full flex items-center justify-center text-white shadow-xl" style="background: var(--accent-primary);"><i data-lucide="play" class="w-5 h-5 fill-current ml-0.5"></i></span></div>
                    <div class="absolute bottom-0 inset-x-0 p-2.5"><div class="text-[11px] font-bold text-white/90">EP {{ $ep?->number ?? 1 }}<span class="text-white/50"> / {{ $totalEps }}</span></div><div class="mt-1.5 h-1 rounded-full bg-white/20 overflow-hidden"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--accent-primary);"></div></div></div>
                </div>
                <div class="mt-2 text-xs sm:text-sm font-semibold text-zinc-200 line-clamp-1">{{ $series->title }}</div>
            </a>
            <button type="button" title="Remove" @click.prevent="fetch('{{ url('/continue-watching/' . $series->id) }}', { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }).then(r => { if (r.ok) gone = true })" class="absolute top-2 right-2 w-7 h-7 rounded-full bg-black/60 text-white/80 hover:text-white hover:bg-black/80 flex items-center justify-center opacity-0 group-hover:opacity-100 focus:opacity-100 transition-opacity"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
        </div>
        @endif
        @endforeach
    </div>
    @endif
</div>
@endsection
