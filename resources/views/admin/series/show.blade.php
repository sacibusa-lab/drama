@extends('layouts.admin')
@section('title', $series->title . ' - ' . $appName)
@section('content')
<div class="max-w-6xl mx-auto space-y-6 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-xs text-slate-500 mb-1">Home / Series / Details</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">{{ $series->title }}</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 font-mono">{{ $series->slug }}</p></div>
        <div class="flex items-center gap-2">
            <a href="{{ url('/series') }}" class="px-3.5 py-2 rounded-lg bg-slate-100 dark:bg-zinc-900 text-xs font-semibold">Back to Series</a>
            <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Manage Episodes ({{ $series->episodes_count ?? $series->episodes()->count() }})</a>
            <a href="{{ url('/series/' . $series->id . '/edit') }}" class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-zinc-100 text-white dark:text-zinc-900 text-xs font-semibold">Edit Series</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">
                <div class="flex flex-wrap items-center gap-2">
                    @if($series->is_featured)<span class="rounded-full bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 px-2.5 py-1 text-[10px] font-bold uppercase">Featured</span>@endif
                    @if($series->is_premium)<span class="rounded-full bg-rose-100 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 px-2.5 py-1 text-[10px] font-bold uppercase">Premium</span>@endif
                    <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase {{ $series->status === 'active' ? 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500' }}">{{ $series->status }}</span>
                    <span class="rounded-full bg-slate-100 dark:bg-zinc-800 px-2.5 py-1 text-[10px] font-bold">{{ $series->content_rating ?? 'All ages' }}</span>
                    @if($series->is_dubbed)<span class="rounded-full bg-violet-100 dark:bg-violet-950/50 text-violet-700 dark:text-violet-300 px-2.5 py-1 text-[10px] font-bold uppercase">Dubbed</span>@endif
                </div>
                <div><h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Synopsis</h2><p class="text-sm leading-relaxed text-slate-700 dark:text-zinc-300 whitespace-pre-line">{{ $series->synopsis ?: 'No synopsis provided.' }}</p></div>
                <div><h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Genres &amp; Plot Tags</h2><div class="flex flex-wrap gap-2">@foreach($series->categories as $c)<span class="rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-300 px-2.5 py-1 text-xs font-semibold">{{ $c->name }}</span>@endforeach @foreach($series->plot_tags ?? [] as $tag)<span class="rounded-lg bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 px-2.5 py-1 text-xs">{{ $tag }}</span>@endforeach</div></div>
                <div><h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Languages</h2><div class="flex flex-wrap gap-2">@foreach($series->languages ?? [] as $lang)<span class="rounded-lg bg-slate-100 dark:bg-zinc-800 px-2.5 py-1 text-xs font-semibold">{{ strtoupper($lang) }}</span>@endforeach</div></div>
            </div>

            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
                <div class="flex items-center justify-between"><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Recent Episodes</h2><a href="{{ url('/series/' . $series->id . '/episodes') }}" class="text-xs font-semibold text-indigo-600">View all episodes →</a></div>
                <div class="divide-y divide-slate-100 dark:divide-zinc-800">
                    @forelse($episodes as $ep)
                    <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-3"><span class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-zinc-800 flex items-center justify-center font-bold">{{ $ep->episode_number }}</span><div><div class="font-semibold">{{ $ep->title ?: 'Episode ' . $ep->episode_number }}</div><div class="text-[10px] text-slate-400">{{ ucfirst($ep->source_type) }} · {{ $ep->quality ?: 'HD' }}</div></div></div>
                        <a href="{{ url('/watch/' . $series->slug . '?episode=' . $ep->episode_number) }}" target="_blank" class="text-[11px] font-semibold text-indigo-600">Watch →</a>
                    </div>
                    @empty
                    <div class="py-6 text-center text-xs text-slate-500">No episodes yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-4">
                <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Poster &amp; Media</h2>
                <img src="{{ $series->poster_url }}" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-800" alt="">
                @if($series->featured_image)<img src="{{ asset_url($series->featured_image) }}" class="w-full rounded-xl border border-zinc-200 dark:border-zinc-800" alt="">@endif
            </div>
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Statistics</h2>
                <div class="grid grid-cols-2 gap-3 text-center">
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-950 p-3"><div class="text-lg font-bold">{{ num($series->views) }}</div><div class="text-[10px] uppercase text-slate-400">Views</div></div>
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-950 p-3"><div class="text-lg font-bold">{{ num($series->likes) }}</div><div class="text-[10px] uppercase text-slate-400">Likes</div></div>
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-950 p-3"><div class="text-lg font-bold">{{ $series->episodes()->count() }}</div><div class="text-[10px] uppercase text-slate-400">Episodes</div></div>
                    <div class="rounded-xl bg-slate-50 dark:bg-zinc-950 p-3"><div class="text-lg font-bold text-emerald-600">{{ $series->free_episodes }}</div><div class="text-[10px] uppercase text-slate-400">Free Ep.</div></div>
                </div>
            </div>
            <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 space-y-2 text-xs">
                <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100 mb-2">SEO Metadata</h2>
                <div><span class="text-slate-400">Meta Title:</span> {{ $series->meta_title ?: '—' }}</div>
                <div><span class="text-slate-400">Meta Keywords:</span> {{ $series->meta_keywords ?: '—' }}</div>
                <div><span class="text-slate-400">Meta Description:</span> {{ $series->meta_description ?: '—' }}</div>
            </div>
            <form method="POST" action="{{ url('/series/' . $series->id) }}" onsubmit="return confirm('Delete this series and all its episodes?')">@csrf @method('DELETE')<button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold">Delete Series</button></form>
        </div>
    </div>
</div>
@endsection
