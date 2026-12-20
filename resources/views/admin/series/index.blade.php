@extends('layouts.admin')
@section('title', 'Series Management - ' . $appName)
@section('content')
<div x-data="{ selected: [] }" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-xs text-slate-500 mb-1">Home / Series</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Series Management</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage mobile short dramas, posters, episode counts, genres, and preview cards.</p></div>
        <a href="{{ url('/series/create') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3.5 py-2"><i data-lucide="plus" class="w-4 h-4"></i>Add New Series</a>
    </div>
    <form method="GET" action="{{ url('/series') }}" class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[180px]"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Search</label><input type="text" name="q" value="{{ request('q') }}" placeholder="Search title or slug..." class="w-full px-3.5 py-2 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Featured</label><select name="featured" class="px-3.5 py-2 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="">All Featured Status</option><option value="yes" @selected(request('featured')==='yes')>Featured Only</option><option value="no" @selected(request('featured')==='no')>Not Featured</option></select></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status</label><select name="status" class="px-3.5 py-2 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="all">All Statuses</option>@foreach(['active'=>'Active','draft'=>'Draft','upcoming'=>'Upcoming','published'=>'Published'] as $v=>$l)<option value="{{ $v }}" @selected(request('status')===$v)>{{ $l }}</option>@endforeach</select></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Per Page</label><select name="per_page" class="px-3.5 py-2 bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">@foreach([10,25,50,100,200] as $pp)<option value="{{ $pp }}" @selected($perPage==$pp)>{{ $pp }} Per Page</option>@endforeach</select></div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Filter Series</button>
    </form>

    <form method="POST" action="{{ url('/series/bulk-delete') }}" id="bulk-form">@csrf
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden">
            <div class="p-4 border-b border-zinc-200 dark:border-zinc-800 flex items-center justify-between gap-3" x-show="selected.length > 0" x-cloak>
                <span class="text-xs font-semibold text-slate-600 dark:text-zinc-300"><span x-text="selected.length"></span> selected series</span>
                <button type="submit" onclick="return confirm('Delete selected series?')" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold">Delete Selected</button>
            </div>
            <div class="overflow-x-auto"><table class="w-full text-left text-xs">
                <thead class="border-b border-zinc-200 dark:border-zinc-800 text-slate-400 uppercase text-[10px] font-semibold"><tr>
                    <th class="py-3 px-4 w-8"><input type="checkbox" class="rounded" @change="selected = $event.target.checked ? @js($series->pluck('id')->values()) : []"></th>
                    <th class="py-3 px-4">Series Poster &amp; Title</th><th class="py-3 px-4">Genres &amp; Tags</th><th class="py-3 px-4">Free Episodes</th><th class="py-3 px-4">Views &amp; Likes</th><th class="py-3 px-4">Badges / Settings</th><th class="py-3 px-4">Status</th><th class="py-3 px-4 text-right">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60">
                    @forelse($series as $s)
                    <tr class="hover:bg-slate-50 dark:hover:bg-zinc-900/40">
                        <td class="py-3 px-4"><input type="checkbox" name="ids[]" value="{{ $s->id }}" class="rounded" x-model="selected"></td>
                        <td class="py-3 px-4"><div class="flex items-center gap-3"><img src="{{ $s->poster_url }}" class="w-10 h-14 object-cover rounded-lg border border-zinc-200 dark:border-zinc-800" alt=""><div><a href="{{ url('/series/' . $s->id) }}" class="font-semibold text-slate-900 dark:text-zinc-100 hover:text-indigo-600">{{ $s->title }}</a><div class="text-[10px] font-mono text-slate-400">{{ $s->slug }}</div></div></div></td>
                        <td class="py-3 px-4"><div class="flex flex-wrap gap-1">@foreach($s->categories->take(3) as $c)<span class="rounded-md bg-slate-100 dark:bg-zinc-900 px-1.5 py-0.5 text-[10px]">{{ $c->name }}</span>@endforeach @if($s->categories->count() > 3)<span class="text-[10px] text-slate-400">+{{ $s->categories->count() - 3 }}</span>@endif</div></td>
                        <td class="py-3 px-4 text-slate-600 dark:text-zinc-300">{{ $s->free_episodes }} Free Ep.</td>
                        <td class="py-3 px-4"><div class="font-semibold text-slate-800 dark:text-zinc-200">{{ num($s->views) }}</div><div class="text-[10px] text-slate-400">{{ num($s->likes) }} likes</div></td>
                        <td class="py-3 px-4"><div class="flex flex-wrap gap-1">@if($s->is_featured)<span class="rounded-full bg-amber-100 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 px-2 py-0.5 text-[10px] font-semibold">Featured</span>@endif @if($s->is_premium)<span class="rounded-full bg-rose-100 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 px-2 py-0.5 text-[10px] font-semibold">Premium</span>@endif @foreach(array_slice($s->languages ?? [], 0, 2) as $lang)<span class="rounded-full bg-slate-100 dark:bg-zinc-800 px-2 py-0.5 text-[10px]">{{ $lang }}</span>@endforeach @if(count($s->languages ?? []) > 2)<span class="text-[10px] text-slate-400">+{{ count($s->languages) - 2 }}</span>@endif</div></td>
                        <td class="py-3 px-4"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $s->status === 'active' ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500' }}">{{ ucfirst($s->status) }}</span></td>
                        <td class="py-3 px-4 text-right"><div class="inline-flex items-center gap-1.5"><a href="{{ url('/series/' . $s->id) }}" class="px-2 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-900 text-[11px] font-semibold">View</a><a href="{{ url('/series/' . $s->id . '/episodes') }}" class="px-2 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-900 text-[11px] font-semibold">Episodes</a><a href="{{ url('/series/' . $s->id . '/edit') }}" class="px-2 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-900 text-[11px] font-semibold">Edit</a></div></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="py-10 text-center text-slate-500">No series found.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            @if($series->hasPages())<div class="px-4 py-4 border-t border-zinc-200 dark:border-zinc-800">{{ $series->links() }}</div>@endif
        </div>
    </form>
</div>
@endsection
