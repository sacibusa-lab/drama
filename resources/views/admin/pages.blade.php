@extends('layouts.admin')
@section('title', 'Manage Pages - ' . $appName)
@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-xs text-slate-500 mb-1">Home / Pages</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Pages</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Create and manage custom static pages.</p></div>
        <a href="{{ url('/pages/create') }}" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3.5 py-2"><i data-lucide="plus" class="w-4 h-4"></i>Add Page</a>
    </div>
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl overflow-hidden">
        <div class="px-5 py-3 border-b border-zinc-200 dark:border-zinc-800 text-xs font-semibold">All Pages ({{ $pages->count() }})</div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs"><thead class="border-b border-zinc-200 dark:border-zinc-800 text-slate-400 uppercase text-[10px] font-semibold"><tr><th class="py-3 px-4">Title</th><th class="py-3 px-4">Slug</th><th class="py-3 px-4">In Footer?</th><th class="py-3 px-4">Status</th><th class="py-3 px-4 text-right">Actions</th></tr></thead>
        <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60">@foreach($pages as $p)
            <tr class="hover:bg-slate-50 dark:hover:bg-zinc-900/40"><td class="py-3 px-4 font-semibold text-slate-900 dark:text-zinc-100">{{ $p->title }}</td><td class="py-3 px-4 font-mono text-slate-500">/p/{{ $p->slug }}</td><td class="py-3 px-4">{{ $p->show_in_footer ? 'Yes' : 'No' }}</td><td class="py-3 px-4"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $p->is_active ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-100 dark:bg-zinc-800 text-zinc-500' }}">{{ $p->is_active ? 'Active' : 'Inactive' }}</span></td><td class="py-3 px-4 text-right"><div class="inline-flex gap-1.5"><a href="{{ url('/pages/' . $p->id . '/edit') }}" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-900 text-[11px] font-semibold">Edit</a><form method="POST" action="{{ url('/pages/' . $p->id) }}" onsubmit="return confirm('Delete this page?')">@csrf @method('DELETE')<button class="px-2.5 py-1.5 rounded-md text-rose-600 text-[11px] font-semibold">Delete</button></form></div></td></tr>
        @endforeach</tbody></table></div>
    </div>
</div>
@endsection
