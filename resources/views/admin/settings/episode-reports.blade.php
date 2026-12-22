@extends('layouts.admin')
@section('title', 'Episode Reports - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Episode Repo…</span>
                <span class="hidden sm:inline">Episode Reports</span>
            </span>
            </nav>
@php
    $tabs = [
        'pending' => ['label' => 'Pending', 'icon' => 'clock'],
        'investigating' => ['label' => 'Investigating', 'icon' => 'eye'],
        'resolved' => ['label' => 'Resolved', 'icon' => 'check-circle-2'],
        'dismissed' => ['label' => 'Dismissed', 'icon' => 'x-circle'],
        'all' => ['label' => 'All Reports', 'icon' => 'list-filter'],
    ];
    $reportRows = $reports->map(fn ($r) => [
        'id' => $r->id,
        'episodeTitle' => 'Episode ' . ($r->episode?->number ?? '?'),
        'seriesTitle' => $r->series?->title ?? 'Unknown Series',
        'reporter' => $r->user?->name ?? 'Deleted User',
        'reason' => $r->reason,
        'details' => $r->details,
        'status' => $r->status,
        'adminNotes' => $r->admin_notes,
        'reportedAt' => $r->created_at?->format('M d, Y H:i'),
    ])->values();
@endphp
<div x-data="reportsManager()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Episode Reports Manager</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Review and manage issue submissions reported by website and application users.</p>
        </div>
    </div>

    <!-- Status Filter Tabs -->
    <div class="border-b border-slate-200 dark:border-zinc-800 flex flex-wrap gap-2">
        @foreach($tabs as $key => $tab)
            <a href="{{ url('/settings/episode-reports') }}?status={{ $key }}" class="px-4 py-2.5 text-xs font-medium border-b-2 transition-all flex items-center gap-2 {{ $status === $key ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400 font-bold' : 'border-transparent text-slate-500 hover:text-slate-900 dark:hover:text-zinc-100' }}" >
                <i data-lucide="{{ $tab['icon'] }}" class="w-4 h-4"></i>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>

    <!-- Main Grid Layout -->
    <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-100 dark:border-zinc-800 text-[11px] font-semibold text-slate-450 uppercase tracking-wider">
                            <th class="py-3 px-4">Episode & Series</th>
                            <th class="py-3 px-4">Reporter</th>
                            <th class="py-3 px-4">Reason</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Reported Date</th>
                            <th class="py-3 px-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                        @forelse($reportRows as $report)
                            @php
                                $statusClass = match ($report['status']) {
                                    'pending' => 'bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400',
                                    'investigating' => 'bg-sky-50 dark:bg-sky-950/20 text-sky-600 dark:text-sky-400',
                                    'resolved' => 'bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400',
                                    default => 'bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-900/20 transition-colors">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900 dark:text-zinc-100">{{ $report['episodeTitle'] }}</div>
                                    <div class="text-slate-500 dark:text-zinc-400 mt-0.5">{{ $report['seriesTitle'] }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700 dark:text-zinc-300">{{ $report['reporter'] }}</td>
                                <td class="py-3.5 px-4">
                                    <span class="text-rose-600 dark:text-rose-455 font-bold text-[10px] uppercase">{{ str_replace('_', ' ', $report['reason']) }}</span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="px-2 py-0.5 rounded-md {{ $statusClass }} font-bold text-[10px] uppercase">{{ $report['status'] }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                    {{ $report['reportedAt'] }}
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <button type="button" @click="openModal(@js($report))" class="text-slate-400 hover:text-indigo-600 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-slate-550 dark:text-zinc-450">
                                    No reports found matching this status filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
            </div>
        </div>
    </div>

    <!-- Alpine Details & Edit Status Modal -->
    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" @keydown.escape.window="closeModal()" >
        <div @click.away="closeModal()" class="w-full max-w-lg bg-white dark:bg-zinc-900 rounded-2xl shadow-2xl overflow-hidden border border-slate-200 dark:border-zinc-800" >
            <div class="p-6 border-b border-slate-100 dark:border-zinc-800 flex justify-between items-center">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100" x-text="'Inspect Episode Report #' + activeReport.id"></h3>
                    <p class="text-[11px] text-slate-550" x-text="activeReport.seriesTitle + ' - ' + activeReport.episodeTitle"></p>
                </div>
                <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-900 dark:hover:text-zinc-100 transition-colors">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form :action="'{{ url('/settings/episode-reports') }}/:id'.replace(':id', activeReport.id)" method="POST">
                @csrf
                @method('PUT')
                <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-slate-400 block font-semibold uppercase text-[10px]">Reporter</span>
                            <span class="text-slate-900 dark:text-zinc-100 font-bold block mt-0.5" x-text="activeReport.reporter"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block font-semibold uppercase text-[10px]">Reason</span>
                            <span class="text-rose-600 dark:text-rose-455 font-bold block mt-0.5" x-text="activeReport.reason.replace('_', ' ').toUpperCase()"></span>
                        </div>
                    </div>
                    <div class="p-3.5 bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 rounded-xl text-xs">
                        <span class="text-slate-400 font-semibold uppercase text-[10px]">Details from User</span>
                        <p class="text-slate-700 dark:text-zinc-300 mt-1 leading-relaxed" x-text="activeReport.details || 'No additional details provided by reporter.'"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Action Status</label>
                        <select name="status" x-model="activeReport.status" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" >
                            <option value="pending">Pending</option>
                            <option value="investigating">Investigating</option>
                            <option value="resolved">Resolved</option>
                            <option value="dismissed">Dismissed / Spam</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Admin Action Notes</label>
                        <textarea name="admin_notes" x-model="activeReport.adminNotes" rows="3" placeholder="Type the action notes (e.g. Fixed stream source URL, episode is working)..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" ></textarea>
                    </div>
                </div>
                <div class="p-6 bg-slate-50 dark:bg-zinc-900/50 border-t border-slate-100 dark:border-zinc-850 flex justify-end gap-3">
                    <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="closeModal()">
                        <span>Cancel</span>
                    </button>
                    <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                        <i data-lucide="check-square" class="w-4 h-4"></i>
                        <span>Update Report & Save Notes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
        function reportsManager() {
            return {
                showEditModal: false,
                activeReport: {
                    id: '',
                    episodeTitle: '',
                    seriesTitle: '',
                    reporter: '',
                    reason: '',
                    details: '',
                    status: 'pending',
                    adminNotes: ''
                },

                openModal(report) {
                    this.activeReport = { ...report };
                    this.showEditModal = true;
                    this.$nextTick(() => {
                        if (window.lucide) {
                            window.lucide.createIcons();
                        }
                    });
                },

                closeModal() {
                    this.showEditModal = false;
                }
            };
        }
    </script>
@endsection
