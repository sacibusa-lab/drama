@extends('layouts.admin')
@section('title', 'Backup & Restore - ' . $appName)
@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-16">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Settings / Backup &amp; Restore</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Backup &amp; Restore</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage your application's data backups.</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Data Management</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Export your current database, import from a backup file, or test your connection.</p>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><h2 class="text-sm font-bold">Database Connection</h2><p class="text-xs text-slate-500 mt-1">Ready to check</p><p class="text-xs text-slate-500">Verify that the server can connect to your database.</p></div>
        <form method="POST" action="{{ url('/settings/backup/test') }}">@csrf<button type="submit" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm font-medium h-9 px-4">Test Database</button></form>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-3">
        <div><h2 class="text-sm font-bold">Backup Data</h2><p class="text-xs text-slate-500 mt-1">Database JSON Export</p><p class="text-xs text-slate-500">Download a JSON backup file of your database.</p></div>
        <form method="POST" action="{{ url('/settings/backup/export') }}">@csrf<button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Export Database to JSON</button></form>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-3" x-data="{ fileName: '', showWarning: false }">
        <div><h2 class="text-sm font-bold">Restore Database</h2><p class="text-xs text-slate-500 mt-1">Upload JSON Backup</p><p class="text-xs text-slate-500">Restore your database from a previously exported JSON file.</p></div>
        <form id="restore-form" method="POST" action="{{ url('/settings/backup/import') }}" enctype="multipart/form-data" @submit.prevent="if (!fileName) { showWarning = true; return; } if (confirm('Restore database? This will overwrite all current data.')) $el.submit();">@csrf
            <input type="file" name="backup_file" accept=".json,application/json" @change="fileName = $event.target.files[0]?.name || ''" class="text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 dark:file:bg-indigo-950 dark:file:text-indigo-400">
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Import to Database</button>
                <span class="text-xs text-slate-400" x-text="fileName || 'No file chosen'"></span>
            </div>
            <div x-show="showWarning" x-cloak class="mt-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900 p-3 text-xs text-amber-700 dark:text-amber-300"><strong>No Backup File Selected:</strong> Please choose a database backup JSON file (<code>.json</code>) from your computer before clicking the restore button.</div>
        </form>
    </div>

    <div x-data="{ open: false }"></div>
</div>
@endsection
