@extends('layouts.admin')
@section('title', 'Episode Reports - ' . $appName)
@section('content')
@php
    $tabs = ['pending' => 'Pending', 'investigating' => 'Investigating', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed', 'all' => 'All Reports'];
    $reportData = $reports->map(function ($r) {
        return [
            'id' => $r->id,
            'episodeTitle' => 'Episode ' . ($r->episode?->number ?? '?'),
            'seriesTitle' => $r->series?->title ?? 'Unknown Series',
            'reporter' => $r->user?->name ?? 'Deleted User',
            'reason' => $r->reason,
            'details' => $r->details,
            'status' => $r->status,
            'adminNotes' => $r->admin_notes,
        ];
    })->values();
@endphp
<div x-data="{
    showEditModal: false,
    activeReport: { id: '', episodeTitle: '', seriesTitle: '', reporter: '', reason: '', details: '', status: 'pending', adminNotes: '' },
    openReport(id) { const r = @js($reportData).find(x => x.id === id); if (!r) return; this.activeReport = { ...r }; this.showEditModal = true; },
    closeModal() { this.showEditModal = false; }
}" class="space-y-6">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Episode Reports</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Episode Reports</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Episode Reports Manager</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Review and manage issue submissions reported by website and application users.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @foreach($tabs as $key => $label)
        <a href="{{ url('/settings/episode-reports' . ($key === 'all' ? '' : '?status=' . $key)) }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ $status === $key ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 hover:bg-slate-200 dark:hover:bg-zinc-800' }}">{{ $label }}</a>
        @endforeach
    </div>
    <div class="w-full overflow-x-auto border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="px-4 py-3">Episode &amp; Series</th><th class="px-4 py-3">Reporter</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Reported Date</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($reports as $report)
                <tr class="hover:bg-slate-50/70 dark:hover:bg-zinc-800/30">
                    <td class="px-4 py-3"><div class="font-semibold">Episode {{ $report->episode?->number ?? '?' }}</div><div class="text-[11px] text-slate-500">{{ $report->series?->title ?? 'Unknown Series' }}</div></td>
                    <td class="px-4 py-3">{{ $report->user?->name ?? 'Deleted User' }}</td>
                    <td class="px-4 py-3"><span class="text-rose-600 font-semibold uppercase text-[10px]">{{ str_replace('_', ' ', $report->reason) }}</span></td>
                    <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $report->status === 'pending' ? 'bg-amber-50 text-amber-700' : ($report->status === 'resolved' ? 'bg-emerald-50 text-emerald-700' : ($report->status === 'dismissed' ? 'bg-zinc-100 text-zinc-500' : 'bg-sky-50 text-sky-700')) }}">{{ ucfirst($report->status) }}</span></td>
                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $report->created_at?->format('M d, Y H:i') }}</td>
                    <td class="px-4 py-3 text-right"><button type="button" @click="openReport({{ $report->id }})" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-semibold">Review</button></td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">No reports found matching this status filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-show="showEditModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="closeModal()">
        <div class="relative w-full max-w-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl overflow-hidden my-8" @click.outside="closeModal()">
            <div class="p-5 border-b border-slate-200 dark:border-zinc-800 flex items-center justify-between">
                <div><h3 class="text-base font-bold">Review Episode Report</h3><p class="text-xs text-slate-500 mt-0.5" x-text="activeReport.episodeTitle + ' • ' + activeReport.seriesTitle"></p></div>
                <button type="button" @click="closeModal()" class="text-slate-400"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" :action="'{{ url('/settings/episode-reports') }}/' + activeReport.id" class="p-5 space-y-4">@csrf @method('PUT')
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div><span class="text-slate-400 block font-semibold uppercase text-[10px]">Reporter</span><span class="font-bold block mt-0.5" x-text="activeReport.reporter"></span></div>
                    <div><span class="text-slate-400 block font-semibold uppercase text-[10px]">Reason</span><span class="text-rose-600 font-bold block mt-0.5 uppercase" x-text="activeReport.reason.replace('_', ' ')"></span></div>
                </div>
                <div class="p-3.5 bg-slate-50 dark:bg-zinc-950 border border-slate-100 dark:border-zinc-800 rounded-xl text-xs"><span class="text-slate-400 font-semibold uppercase text-[10px]">Details from User</span><p class="text-slate-700 dark:text-zinc-300 mt-1 leading-relaxed" x-text="activeReport.details || 'No additional details provided by reporter.'"></p></div>
                <div><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Action Status</label><select name="status" x-model="activeReport.status" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"><option value="pending">Pending</option><option value="investigating">Investigating</option><option value="resolved">Resolved</option><option value="dismissed">Dismissed / Spam</option></select></div>
                <div><label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Admin Action Notes</label><textarea name="admin_notes" x-model="activeReport.adminNotes" rows="3" placeholder="Type the action notes (e.g. Fixed stream source URL, episode is working)..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></textarea></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="closeModal()" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="inline-flex items-center gap-2 rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4"><i data-lucide="check-square" class="w-4 h-4"></i>Update Report &amp; Save Notes</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
