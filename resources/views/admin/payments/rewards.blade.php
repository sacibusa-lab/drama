@extends('layouts.admin')
@section('title', 'Rewards System - ' . $appName)
@section('content')
@php
    $rewardPlatforms = [
        'web' => ['label' => 'Website Ads', 'icon' => 'globe'],
        'android' => ['label' => 'Android Ads', 'icon' => 'smartphone'],
        'ios' => ['label' => 'iOS Ads', 'icon' => 'apple'],
    ];
    $taskJson = fn ($t) => [
        'id' => $t->id,
        'platform' => $t->platform,
        'title' => $t->title,
        'type' => $t->type,
        'target_url' => $t->target_url,
        'reward_coins' => (int) $t->reward_coins,
        'is_active' => (bool) $t->is_active,
        'sort_order' => (int) $t->sort_order,
        'created_at' => $t->created_at?->toJSON(),
        'updated_at' => $t->updated_at?->toJSON(),
    ];
@endphp
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Rewards System</span>
                <span class="hidden sm:inline">Rewards System</span>
            </span>
            </nav>

    <div class="space-y-6 max-w-none w-full"
         x-data="{
            tab: localStorage.getItem('rewards_tab') || 'web',
            modalOpen: false,
            mode: 'create',
            task: { id: null, platform: 'web', title: '', type: 'link', target_url: '', reward_coins: 20, sort_order: 0, is_active: true },
            storeUrl: '{{ url('/payments/rewards/tasks') }}',
            updateBaseUrl: '{{ url('/payments/rewards/tasks') }}',
            openCreate() {
                this.mode = 'create';
                this.task = { id: null, platform: this.tab, title: '', type: 'link', target_url: '', reward_coins: 20, sort_order: 0, is_active: true };
                this.modalOpen = true;
            },
            openEdit(t) {
                this.mode = 'edit';
                this.task = {
                    id: t.id,
                    platform: t.platform,
                    title: t.title || '',
                    type: t.type || 'link',
                    target_url: t.target_url || '',
                    reward_coins: parseInt(t.reward_coins || 0),
                    sort_order: parseInt(t.sort_order || 0),
                    is_active: !!t.is_active
                };
                this.modalOpen = true;
            },
            setTab(t) {
                this.tab = t;
                localStorage.setItem('rewards_tab', t);
            },
            get formAction() {
                return this.mode === 'create' ? this.storeUrl : (this.updateBaseUrl + '/' + this.task.id);
            }
         }"
    >
        
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100 uppercase">Rewards System</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure coin rewards, weekly check-ins, and manual tasks.</p>
            </div>
            <div class="flex items-center gap-3">
                <button type="button" @click="openCreate()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold shadow-lg shadow-rose-600/20 transition-all">
                    <i data-lucide="plus" class="w-4 h-4"></i>
                    <span>Add Task</span>
                </button>
            </div>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto">
                @foreach($rewardPlatforms as $pkey => $pmeta)
                <button type="button"
                        @click="setTab('{{ $pkey }}')"
                        :class="tab === '{{ $pkey }}' ? 'bg-zinc-950 text-white border-white/10' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-400 border-slate-200 dark:border-zinc-800 hover:text-slate-900 dark:hover:text-zinc-100'"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-xs font-semibold transition-colors whitespace-nowrap">
                    <i data-lucide="{{ $pmeta['icon'] }}" class="w-4 h-4"></i>
                    <span>{{ $pmeta['label'] }}</span>
                </button>
                @endforeach
            </div>

                    @foreach($rewardPlatforms as $pkey => $pmeta)
            <div x-show="tab === '{{ $pkey }}'" x-cloak class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 lg:col-span-5">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Daily Check-in</h3>
                                            </div>
                    </div>
    
    <div class="p-6">
        <form method="POST" action="{{ url('/payments/rewards/settings') }}" class="space-y-4">
                        @csrf                        <input type="hidden" name="_method" value="PUT">                        <input type="hidden" name="platform" value="{{ $pkey }}">

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-amber-500/10 border border-amber-500/20 text-amber-500 flex items-center justify-center">
                                    <i data-lucide="flame" class="w-4 h-4"></i>
                                </div>
                                <div>
                                    <div class="text-xs font-bold text-slate-900 dark:text-zinc-100 uppercase">Day 1 to 7 schedule</div>
                                    <div class="text-[11px] text-slate-500 dark:text-zinc-500">Set how many coins users earn daily.</div>
                                </div>
                            </div>

                            <label class="inline-flex items-center gap-2">
                                <input type="hidden" name="enabled" value="0">
                                <input type="checkbox" name="enabled" value="1" class="rounded border-slate-300 dark:border-zinc-800 text-emerald-600 focus:ring-emerald-500 w-5 h-5" @checked($config[$pkey]['enabled'])>
                                <span class="text-[11px] font-bold text-slate-700 dark:text-zinc-300 uppercase tracking-wider">Online</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 1</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_1" type="number" min="0" value="{{ $config[$pkey]['days'][1] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 2</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_2" type="number" min="0" value="{{ $config[$pkey]['days'][2] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 3</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_3" type="number" min="0" value="{{ $config[$pkey]['days'][3] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 4</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_4" type="number" min="0" value="{{ $config[$pkey]['days'][4] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 5</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_5" type="number" min="0" value="{{ $config[$pkey]['days'][5] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 6</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_6" type="number" min="0" value="{{ $config[$pkey]['days'][6] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                            <div class="rounded-2xl bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-zinc-500">Day 7</div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="text-amber-500">
                                            <i data-lucide="coins" class="w-4 h-4"></i>
                                        </div>
                                        <input name="day_7" type="number" min="0" value="{{ $config[$pkey]['days'][7] }}" class="w-full px-3 py-2 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                                    </div>
                                </div>
                                                    </div>

                        <div class="pt-2">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-2xl bg-amber-500 hover:bg-amber-400 text-zinc-950 text-xs font-extrabold uppercase tracking-wider shadow-lg shadow-amber-500/20 transition-all">
                                <i data-lucide="save" class="w-4 h-4"></i>
                                <span>Update Schedule</span>
                            </button>
                        </div>
                    </form>
    </div>
</div>

                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 lg:col-span-7 min-h-[640px]">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Reward Tasks</h3>
                                            </div>
                    </div>
    
    <div class="p-6">
        <div class="overflow-x-auto min-h-[560px]">
                        <table class="w-full text-left text-sm">
                            <thead class="text-[11px] uppercase tracking-wider text-slate-400 dark:text-zinc-500">
                                <tr>
                                    <th class="py-4 px-4">Task Title</th>
                                    <th class="py-4 px-4">Type</th>
                                    <th class="py-4 px-4">Reward</th>
                                    <th class="py-4 px-4 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-zinc-800">
                                @forelse($tasks[$pkey] ?? [] as $task)
                                    <tr>
                                        <td class="py-4 px-4 font-semibold text-slate-900 dark:text-zinc-100">{{ $task->title }}</td>
                                        <td class="py-4 px-4">
                                            @if($task->type === 'ad')
                                                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-violet-50 dark:bg-violet-950/30 text-violet-700 dark:text-violet-400 border border-violet-200 dark:border-violet-800/60 text-[10px] font-extrabold uppercase tracking-wider">
                                                    <i data-lucide="play" class="w-3.5 h-3.5"></i> Ad
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/30 text-indigo-700 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/60 text-[10px] font-extrabold uppercase tracking-wider">
                                                    <i data-lucide="link" class="w-3.5 h-3.5"></i> Link
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4 font-mono text-amber-600 dark:text-amber-400 font-bold">
                                            +{{ $task->reward_coins }}
                                        </td>
                                        <td class="py-4 px-4 text-right">
                                            <div class="inline-flex items-center gap-2">
                                                <button type="button"
                                                        @click='openEdit(@json($taskJson($task)))'
                                                        class="p-2 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                                                        title="Edit">
                                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                                </button>
                                                <form method="POST" action="{{ url('/payments/rewards/tasks/' . $task->id) }}" data-confirm-task-delete>
                                                    @csrf
                                                    <input type="hidden" name="_method" value="DELETE">
                                                    <button type="submit"
                                                            class="p-2 rounded-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 hover:text-rose-600 dark:hover:text-rose-400 transition-colors"
                                                            title="Delete">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-24 px-4 text-center text-slate-500 dark:text-zinc-500 text-sm">
                                            No tasks created yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
    </div>
</div>
            </div>
            @endforeach
            <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/60" @click="modalOpen = false"></div>
            <div class="relative w-full max-w-2xl rounded-3xl bg-white dark:bg-zinc-950 border border-slate-200 dark:border-white/10 shadow-2xl overflow-hidden">
                <div class="p-6 border-b border-slate-200 dark:border-zinc-800 flex items-center justify-between">
                    <div class="text-sm font-extrabold text-slate-900 dark:text-zinc-100 uppercase tracking-wider" x-text="mode === 'create' ? 'Add Reward Task' : 'Edit Reward Task'"></div>
                    <button type="button" @click="modalOpen = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-zinc-900">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form method="POST" :action="formAction" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @csrf                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <input type="hidden" name="platform" :value="task.platform">

                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Task Title</label>
                        <input name="title" type="text" x-model="task.title" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="Following on Instagram" required>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Type</label>
                        <select name="type" x-model="task.type" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                            <option value="link">link</option>
                            <option value="ad">ad</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Reward Coins</label>
                        <input name="reward_coins" type="number" min="0" x-model.number="task.reward_coins" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" required>
                    </div>

                    <div x-show="task.type === 'link'" x-cloak class="md:col-span-2">
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Target URL</label>
                        <input name="target_url" type="url" x-model="task.target_url" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50" placeholder="https://instagram.com/your-page">
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-zinc-500">Optional. Used by clients to open the destination link.</div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Sort Order</label>
                        <input name="sort_order" type="number" min="0" x-model.number="task.sort_order" class="w-full px-3.5 py-2.5 bg-white dark:bg-zinc-900/60 border border-slate-200 dark:border-zinc-700/70 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500/25 focus:border-indigo-500/50">
                    </div>

                    <div class="flex items-center gap-2">
                        <label class="flex items-center gap-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="task.is_active" class="rounded border-slate-300 dark:border-zinc-800 text-emerald-600 focus:ring-emerald-500 w-5 h-5">
                            <span class="text-sm font-semibold text-slate-900 dark:text-zinc-100">Active</span>
                        </label>
                    </div>

                    <div class="md:col-span-2 flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2.5 rounded-xl bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 text-slate-700 dark:text-zinc-300 text-xs font-semibold">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-extrabold uppercase tracking-wider shadow-lg shadow-indigo-600/20">
                            Save
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('form[data-confirm-task-delete]').forEach((form) => {
                form.addEventListener('submit', (e) => {
                    e.preventDefault();
                    Swal.fire({
                        title: 'Delete this task?',
                        text: 'This action cannot be undone.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Delete',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#e11d48'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            });
        });
    </script>
@endsection
