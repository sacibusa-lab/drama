@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container py-8 md:py-12 space-y-12">
    <div class="pt-4 pb-6 flex items-center justify-between">
        <div class="space-y-1">
            <h1 class="text-2xl md:text-3xl font-extrabold text-white tracking-tight Outfit uppercase">All Categories</h1>
            <p class="text-xs text-zinc-500 font-light">Explore our vast library of premium short drama series grouped by genres.</p>
        </div>
        <a href="{{ url('/') }}" class="px-4 py-2 bg-zinc-900 hover:bg-zinc-800 border border-zinc-800 text-zinc-300 text-xs font-semibold rounded-xl flex items-center gap-1.5 transition-colors"><i data-lucide="chevron-left" class="w-3.5 h-3.5"></i> Back to Home</a>
    </div>
    <div class="space-y-12">
        @foreach($categoryRows as $row)
            @include('public.partials.series-row', ['title' => $row['category']->name, 'icon' => $row['category']->icon, 'seriesList' => $row['series'], 'viewAll' => url('/category/' . $row['category']->slug)])
        @endforeach
    </div>
    <div class="space-y-4 pt-4 border-t border-zinc-900">
        <div class="flex items-center gap-2 pb-3 sm:pb-4"><span class="w-1 h-5 rounded-full bg-rose-600" style="background: var(--accent-primary);"></span><h2 class="text-base sm:text-xl font-bold tracking-tight text-white uppercase Outfit">Discover More</h2></div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 sm:gap-4 lg:gap-5">
            @foreach($allSeries as $series)
                @include('public.partials.series-card', ['series' => $series, 'rank' => null])
            @endforeach
        </div>
    </div>
</div>
@endsection
