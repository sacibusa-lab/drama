@extends('layouts.admin')
@section('title', 'System Operational Status - ' . $appName)
@section('content')
<div class="space-y-6">
    <div><div class="text-xs text-slate-500 mb-1">Home / System Operational Status</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">System Operational Status</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Current runtime, database, storage and service health.</p></div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($status as $group => $values)
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl p-5">
            <div class="flex items-center justify-between mb-4"><h2 class="text-sm font-bold text-zinc-900 dark:text-zinc-100">{{ $group }}</h2><span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 text-[10px] font-semibold text-emerald-600 dark:text-emerald-400"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Operational</span></div>
            <dl class="space-y-2 text-xs">@foreach($values as $k => $v)<div class="flex justify-between gap-3"><dt class="text-slate-500 capitalize">{{ str_replace('_',' ', $k) }}</dt><dd class="font-mono font-semibold text-zinc-800 dark:text-zinc-200 text-right break-all">{{ is_bool($v) ? ($v ? 'true' : 'false') : $v }}</dd></div>@endforeach</dl>
        </div>
        @endforeach
    </div>
</div>
@endsection
