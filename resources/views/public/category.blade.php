@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container py-8 md:py-12 space-y-10">
    <div class="p-8 md:p-12 bg-zinc-950/40 border border-zinc-900 rounded-3xl backdrop-blur-md relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
        <div class="space-y-2 z-10 max-w-2xl text-left">
            <h1 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight Outfit">{{ $category->name }}</h1>
            <p class="text-xs sm:text-sm text-zinc-400 font-light leading-relaxed">{{ $category->description ?: 'Explore our premium selection of vertical short drama series in the ' . $category->name . ' category.' }}</p>
        </div>
        <a href="{{ url('/dramas') }}" class="px-5 py-2.5 bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 text-zinc-300 text-xs font-semibold rounded-xl flex items-center gap-2 transition-colors z-10"><i data-lucide="chevron-left" class="w-4 h-4"></i> Back to Catalog</a>
        <div class="absolute -right-20 -top-20 w-60 h-60 rounded-full bg-rose-600/10 blur-[80px] pointer-events-none"></div>
    </div>
    <div class="space-y-6">
        <h2 class="text-lg font-bold text-white uppercase tracking-wider Outfit">Dramas in this Category</h2>
        @if($seriesList->isEmpty())
            <div class="py-16 text-center text-sm text-zinc-500">No series found in this category.</div>
        @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-x-5 lg:gap-x-6 gap-y-8 lg:gap-y-10">
            @foreach($seriesList as $series)
                @include('public.partials.series-card', ['series' => $series, 'rank' => null])
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
