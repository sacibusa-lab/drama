@extends('layouts.admin')
@section('title', 'Bulk Upload Episodes - ' . $series->title . ' - ' . $appName)
@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-16" x-data="{ rows: [{ number: {{ $next }}, quality: '1080p' }], addRow() { const last = this.rows.length ? Number(this.rows[this.rows.length - 1].number) : {{ $next - 1 }}; this.rows.push({ number: (isNaN(last) ? {{ $next - 1 }} : last) + 1, quality: '1080p' }); }, removeRow(i) { if (this.rows.length > 1) this.rows.splice(i, 1); } }">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Series / <a href="{{ url('/series/' . $series->id) }}" class="hover:text-indigo-600">{{ $series->title }}</a> / <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="hover:text-indigo-600">Episodes</a> / Bulk Upload</div>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Bulk Upload Episodes</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Upload multiple video files for: <span class="font-semibold text-slate-700 dark:text-zinc-200">{{ $series->title }}</span></p></div>
            <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="inline-flex items-center gap-2 rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to Episodes</a>
        </div>
    </div>

    <form method="POST" action="{{ url('/series/' . $series->id . '/episodes/bulk-store') }}" enctype="multipart/form-data" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">
        @csrf
        <div class="rounded-xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/50 p-4 text-xs text-indigo-700 dark:text-indigo-300">
            <div class="font-semibold mb-1 flex items-center gap-2"><i data-lucide="info" class="w-4 h-4"></i>Bulk Upload Tips</div>
            <ul class="list-disc pl-5 space-y-1">
                <li>Select a video file for each episode row. Existing episode numbers will be updated.</li>
                <li>Supported formats: MP4, MKV, MOV, WebM. Maximum 512MB per file.</li>
                <li>You can also import episodes already stored in a media folder from the Episodes page.</li>
            </ul>
        </div>

        <div class="space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="flex flex-col sm:flex-row sm:items-end gap-3 rounded-xl border border-slate-200 dark:border-zinc-800 bg-slate-50/40 dark:bg-zinc-950/40 p-4">
                    <div class="w-32"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Episode No.</label><input type="number" min="1" required x-model.number="row.number" :name="`episodes[${index}][number]`" class="w-full px-3 py-2 bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"></div>
                    <div class="w-32"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Quality</label><select x-model="row.quality" :name="`episodes[${index}][quality]`" class="w-full px-3 py-2 bg-white dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm"><option value="360p">360p</option><option value="480p">480p</option><option value="720p">720p</option><option value="1080p">1080p</option></select></div>
                    <div class="flex-1"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Video File</label><input type="file" required accept="video/*,.mkv" :name="`episodes[${index}][video]`" class="w-full text-xs"></div>
                    <input type="hidden" :name="`episodes[${index}][source_type]`" value="upload">
                    <button type="button" @click="removeRow(index)" x-show="rows.length > 1" class="p-2 text-slate-400 hover:text-rose-600" title="Remove row"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </div>
            </template>
            <button type="button" @click="addRow()" class="inline-flex items-center gap-2 rounded-lg border border-dashed border-slate-300 dark:border-zinc-700 px-4 py-2 text-xs font-semibold text-slate-600 dark:text-zinc-300 hover:border-indigo-500 hover:text-indigo-600"><i data-lucide="plus" class="w-4 h-4"></i>Add Another Episode Row</button>
        </div>

        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100 dark:border-zinc-800">
            <a href="{{ url('/series/' . $series->id . '/episodes') }}" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4 inline-flex items-center">Cancel</a>
            <button type="submit" class="rounded-md bg-zinc-900 hover:bg-zinc-900/90 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Upload Episodes</button>
        </div>
    </form>
</div>
@endsection
