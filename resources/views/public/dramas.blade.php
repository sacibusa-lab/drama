@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container py-8 md:py-12">
    <div class="pt-4 pb-6 flex items-center justify-between mb-8">
        <div class="space-y-1">
            <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight Outfit uppercase">All Series</h1>
            <p class="text-xs text-zinc-500 font-light">{{ $seriesList->count() }} drama series in our catalog</p>
        </div>
        <a href="{{ url('/') }}" class="px-4 py-2 bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 text-zinc-300 text-xs font-semibold rounded-xl flex items-center gap-1.5 transition-colors"><i data-lucide="chevron-left" class="w-3.5 h-3.5"></i> Back to Home</a>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 mb-8">
        <a href="{{ url('/dramas') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold transition-all duration-300 {{ !$selected ? 'text-white shadow-lg' : 'bg-zinc-900 border border-zinc-800 text-zinc-300 hover:text-white hover:border-zinc-700' }}" @if(!$selected) style="background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%);" @endif><i data-lucide="compass" class="w-3.5 h-3.5"></i><span>All</span></a>
        @foreach($categories as $cat)
        <a href="{{ url('/dramas?category=' . $cat->slug) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold transition-all duration-300 {{ $selected === $cat->slug ? 'text-white shadow-lg' : 'bg-zinc-900 border border-zinc-800 text-zinc-300 hover:text-white hover:border-zinc-700' }}" @if($selected === $cat->slug) style="background: linear-gradient(135deg, var(--accent-primary) 0%, var(--primary-color-to, var(--accent-primary)) 100%);" @endif><i data-lucide="{{ $cat->icon }}" class="w-3.5 h-3.5"></i><span>{{ $cat->name }}</span></a>
        @endforeach
    </div>
    @if($seriesList->isEmpty())
        <div class="py-20 text-center text-sm text-zinc-500">No series found in this category.</div>
    @else
    <div id="series-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-x-4 sm:gap-x-5 lg:gap-x-6 gap-y-8 lg:gap-y-10">
        @foreach($seriesList as $series)
            @include('public.partials.series-card', ['series' => $series, 'rank' => null])
        @endforeach
    </div>
    @endif
</div>
@endsection
