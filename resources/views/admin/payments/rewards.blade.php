@extends('layouts.admin')
@section('title', 'Rewards System - ' . $appName)
@section('content')
@php
    $platformLabels = ['web' => 'Website Ads', 'android' => 'Android Ads', 'ios' => 'iOS Ads'];
    $cfg = $config[$platform];
    $taskData = $tasks->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'type' => $t->type, 'reward_coins' => $t->reward_coins, 'target_url' => $t->target_url, 'sort_order' => $t->sort_order, 'is_active' => (bool) $t->is_active])->values();
@endphp
<div x-data="{
    taskModal: false, editing: false, taskAction: '{{ url('/payments/rewards/tasks') }}',
    task: { id: null, title: '', type: 'ad', reward_coins: 20, target_url: '', sort_order: 0, is_active: true },
    openCreate() { this.editing = false; this.taskAction = '{{ url('/payments/rewards/tasks') }}'; this.task = { id: null, title: '', type: 'ad', reward_coins: 20, target_url: '', sort_order: 0, is_active: true }; this.taskModal = true; },
    openEdit(id) { const t = @js($taskData).find(x => x.id === id); if (!t) return; this.editing = true; this.taskAction = '{{ url('/payments/rewards/tasks') }}/' + id; this.task = { ...t }; this.taskModal = true; }
}" class="max-w-5xl mx-auto space-y-6 pb-16">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / Rewards System</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Rewards System</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure coin rewards, weekly check-ins, and manual tasks.</p></div>
        <button type="button" @click="openCreate()" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3.5 py-2"><i data-lucide="plus" class="w-4 h-4"></i>Add Task</button>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach($platformLabels as $key => $label)
        <a href="{{ url('/payments/rewards?platform=' . $key) }}" class="px-3.5 py-2 rounded-lg text-xs font-semibold {{ $platform === $key ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-600 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Daily Check-in</h2><p class="text-xs text-slate-500 mt-1">Day 1 to 7 schedule</p><p class="text-xs text-slate-500">Set how many coins users earn daily.</p></div>
            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold {{ $cfg['enabled'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' }}">{{ $cfg['enabled'] ? 'Online' : 'Offline' }}</span>
        </div>
        <form method="POST" action="{{ url('/payments/rewards/settings') }}" class="space-y-4">@csrf @method('PUT')
            <input type="hidden" name="platform" value="{{ $platform }}">
            <input type="hidden" name="enabled" value="0">
            <label class="inline-flex items-center gap-2 text-xs font-semibold"><input type="checkbox" name="enabled" value="1" {{ $cfg['enabled'] ? 'checked' : '' }} class="rounded">Enabled</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
                @for($i = 1; $i <= 7; $i++)
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Day {{ $i }}</label><input type="number" name="day_{{ $i }}" min="0" value="{{ $cfg['days'][$i] ?? $i * 10 }}" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm font-bold"></div>
                @endfor
            </div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Update Schedule</button></div>
        </form>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-zinc-800"><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Reward Tasks</h2></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="px-4 py-3">Task Title</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Reward</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($tasks as $task)
                <tr>
                    <td class="px-4 py-3"><div class="font-semibold">{{ $task->title }}</div>@if($task->target_url)<div class="text-[10px] text-slate-400 truncate max-w-xs">{{ $task->target_url }}</div>@endif</td>
                    <td class="px-4 py-3"><span class="rounded-md bg-slate-100 dark:bg-zinc-800 px-2 py-0.5 text-[10px] font-semibold capitalize">{{ $task->type }}</span></td>
                    <td class="px-4 py-3 font-semibold text-emerald-600">+{{ $task->reward_coins }}</td>
                    <td class="px-4 py-3 text-right"><div class="inline-flex items-center gap-1">
                        <button type="button" @click="openEdit({{ $task->id }})" class="p-1.5 text-slate-400 hover:text-indigo-600" title="Edit"><i data-lucide="edit-3" class="w-4 h-4"></i></button>
                        <form method="POST" action="{{ url('/payments/rewards/tasks/' . $task->id) }}" class="inline" onsubmit="return confirm('Delete this task?')">@csrf @method('DELETE')<button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600" title="Delete"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                    </div></td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-4 py-10 text-center text-slate-400">No tasks created yet.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>

    <div x-show="taskModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @keydown.escape.window="taskModal = false">
        <div class="relative w-full max-w-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4" @click.outside="taskModal = false">
            <div class="flex items-center justify-between"><h3 class="text-base font-bold" x-text="editing ? 'Edit Reward Task' : 'Add Reward Task'"></h3><button type="button" @click="taskModal = false" class="text-slate-400"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="taskAction" class="space-y-3">@csrf
                <input type="hidden" name="_method" value="PUT" :disabled="!editing">
                <input type="hidden" name="platform" value="{{ $platform }}">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Task Title *</label><input name="title" x-model="task.title" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Type</label><select name="type" x-model="task.type" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="link">link</option><option value="ad">ad</option></select></div>
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Reward Coins</label><input type="number" name="reward_coins" min="0" x-model.number="task.reward_coins" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                </div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Target URL</label><input type="url" name="target_url" x-model="task.target_url" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><p class="text-[11px] text-slate-500 mt-1">Optional. Used by clients to open the destination link.</p></div>
                <div class="grid grid-cols-2 gap-3 items-center">
                    <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Sort Order</label><input type="number" name="sort_order" min="0" x-model.number="task.sort_order" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <label class="flex items-center gap-2 text-xs font-semibold pt-4"><input type="checkbox" name="is_active" value="1" x-model="task.is_active" class="rounded">Active</label>
                </div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="taskModal = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
