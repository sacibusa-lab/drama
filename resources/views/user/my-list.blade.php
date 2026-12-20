@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('content')
<div class="site-container space-y-6 pb-16 pt-10">
    <div id="explore" class="space-y-4 sm:space-y-6 pt-2">
        <div class="flex items-center gap-2 pb-3 sm:pb-4"><span class="w-1 h-5 rounded-full bg-rose-600" style="background: var(--accent-primary);"></span><h2 class="text-base sm:text-xl font-bold tracking-tight text-white uppercase Outfit">My Watchlist</h2></div>
        @if($seriesList->isEmpty())
            <div class="py-20 text-center text-sm text-zinc-500">Your watchlist is empty. Add dramas to keep them here.</div>
        @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3 sm:gap-4 lg:gap-5">
            @foreach($seriesList as $series)
                @include('public.partials.series-card', ['series' => $series, 'rank' => null])
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
