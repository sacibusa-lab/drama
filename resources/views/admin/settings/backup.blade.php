@extends('layouts.admin')
@section('title', 'Backup & Restore - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <a href="{{ url('/settings') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 max-w-[120px] sm:max-w-[180px] truncate align-baseline">Settings</a>
                    <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Backup &amp; Res…</span>
                <span class="hidden sm:inline">Backup &amp; Restore</span>
            </span>
            </nav>

    <div x-data="databaseConsole()" class="max-w-3xl mx-auto space-y-6">
        <!-- Page Title & Header -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Backup & Restore</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage your application's data backups.</p>
        </div>

        <!-- System messages -->
                
        <!-- Data Management Main Card -->
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
            <div class="px-6 pt-6 flex items-start justify-between gap-4">
            <div class="space-y-1.5">
                                    <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Data Management</h3>
                                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Export your current database, import from a backup file, or test your connection.</p>
                            </div>
                    </div>
    
    <div class="p-6">
        <div class="space-y-6 pt-4">
                
                <!-- 1. Database Connection Status -->
                <div class="space-y-2 pb-6 border-b border-slate-100 dark:border-zinc-800/80">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Database Connection</h3>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50 dark:bg-zinc-950/50 p-4 rounded-xl border border-slate-100 dark:border-zinc-800/60">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full" :class="connectionStatus === 'healthy' ? 'bg-emerald-500 animate-pulse' : (connectionStatus === 'failed' ? 'bg-rose-500' : 'bg-slate-400')"></span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-zinc-200" x-text="connectionStatusText">Ready to check</span>
                            </div>
                            <span class="block text-[10px] text-slate-500">Verify that the server can connect to your database.</span>
                        </div>
                        
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" :disabled="loading" @click="checkConnection">
        <i data-lucide="database" class="w-4 h-4"></i>        <span><span x-show="!loading">Test Database</span>
                            <span x-show="loading">Testing...</span></span>
    </button>
                    </div>

                    <!-- Connection details output -->
                    <div x-show="resultMessage" x-cloak 
                        class="p-3.5 rounded-lg text-[11px] font-mono leading-relaxed"
                        :class="connectionStatus === 'healthy' ? 'bg-emerald-50/50 dark:bg-emerald-950/20 text-emerald-700 dark:text-emerald-400 border border-emerald-100/60 dark:border-emerald-800/40' : 'bg-rose-50/50 dark:bg-rose-950/20 text-rose-700 dark:text-rose-400 border border-rose-100/60 dark:border-rose-800/40'"
                    >
                        <span x-text="resultMessage"></span>
                    </div>
                </div>

                <!-- 2. Export Backup Data -->
                <div class="space-y-2 pb-6 border-b border-slate-100 dark:border-zinc-800/80">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Backup Data</h3>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50 dark:bg-zinc-950/50 p-4 rounded-xl border border-slate-100 dark:border-zinc-800/60">
                        <div class="space-y-1">
                            <span class="block text-xs font-semibold text-slate-800 dark:text-zinc-200">Database JSON Export</span>
                            <span class="block text-[10px] text-slate-500">Download a JSON backup file of your database.</span>
                        </div>
                        
                        <form method="POST" action="{{ url('/settings/backup/export') }}">
                            @csrf                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="download" class="w-4 h-4"></i>        <span>Export Database to JSON</span>
    </button>
                        </form>
                    </div>
                </div>

                <!-- 3. Restore Database Backup -->
                <div class="space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-zinc-500">Restore Database</h3>
                    
                    <form id="restore-form" method="POST" action="{{ url('/settings/backup/import') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf                        
                        <div class="bg-slate-50 dark:bg-zinc-950/50 p-4 rounded-xl border border-slate-100 dark:border-zinc-800/60 space-y-4">
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-800 dark:text-zinc-200">Upload JSON Backup</label>
                                <span class="block text-[10px] text-slate-500">Restore your database from a previously exported JSON file.</span>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                                <input 
                                    type="file" 
                                    name="backup_file" 
                                    required 
                                    accept=".json"
                                    class="block w-full text-xs text-slate-500 dark:text-zinc-400
                                        file:mr-4 file:py-2 file:px-4
                                        file:rounded-xl file:border-0
                                        file:text-xs file:font-semibold
                                        file:bg-slate-100 file:text-slate-700
                                        dark:file:bg-zinc-900 dark:file:text-zinc-300
                                        hover:file:bg-slate-200/80 dark:hover:file:bg-zinc-800/80
                                        cursor-pointer"
                                />
                                <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs sm:shrink-0" @click="triggerRestore()">
        <i data-lucide="upload-cloud" class="w-4 h-4"></i>        <span>Import to Database</span>
    </button>
                            </div>
                            
                                                    </div>
                    </form>
                </div>

            </div>
    </div>
</div>

    <!-- Confirm Restore Modal -->
    <div 
        x-show="restoreModalOpen" 
        class="fixed inset-0 z-50 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
    >
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>

        <!-- Modal Wrapper -->
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div 
                class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-zinc-900 px-4 pt-5 pb-4 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:p-6 border border-slate-200 dark:border-zinc-800"
                @click.away="restoreModalOpen = false"
            >
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-rose-50 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 sm:mx-0 sm:h-10 sm:w-10">
                        <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Restore Database Backup</h3>
                        <div class="mt-2">
                            <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
                                <strong class="text-rose-600 dark:text-rose-400 font-semibold">WARNING:</strong> Restoring the database will overwrite all your current data, users, settings, and logs with the contents of the uploaded backup file. This action is irreversible.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-slate-100 dark:border-zinc-800/80 pt-4">
                    <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="restoreModalOpen = false">
                <span>Cancel</span>
    </button>
                    <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs" @click="confirmRestore()">
        <i data-lucide="check" class="w-4 h-4"></i>        <span>Yes, Restore Database</span>
    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- No File Selected Warning Modal -->
    <div 
        x-show="fileWarningModalOpen" 
        class="fixed inset-0 z-50 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        x-cloak
    >
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>

        <!-- Modal Wrapper -->
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div 
                class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-zinc-900 px-4 pt-5 pb-4 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-md sm:p-6 border border-slate-200 dark:border-zinc-800"
                @click.away="fileWarningModalOpen = false"
            >
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 dark:bg-amber-950/30 text-amber-600 dark:text-amber-500 sm:mx-0 sm:h-10 sm:w-10">
                        <i data-lucide="alert-circle" class="w-5 h-5"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-zinc-100">No Backup File Selected</h3>
                        <div class="mt-2">
                            <p class="text-xs text-slate-500 dark:text-zinc-400 leading-relaxed">
                                Please choose a database backup JSON file (`.json`) from your computer before clicking the restore button.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="mt-6 flex justify-end border-t border-slate-100 dark:border-zinc-800/80 pt-4">
                    <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs" @click="fileWarningModalOpen = false">
                <span>OK</span>
    </button>
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Alpine.js Connection Testing Handler -->
    <script>
        function databaseConsole() {
            return {
                loading: false,
                connectionStatus: 'pending', // pending, healthy, failed
                connectionStatusText: 'Ready to check',
                resultMessage: '',
                restoreModalOpen: false,
                fileWarningModalOpen: false,

                triggerRestore() {
                    const fileInput = document.querySelector('input[name="backup_file"]');
                    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                        this.fileWarningModalOpen = true;
                        return;
                    }
                    this.restoreModalOpen = true;
                },

                confirmRestore() {
                    this.restoreModalOpen = false;
                    document.getElementById('restore-form').submit();
                },

                async checkConnection() {
                    this.loading = true;
                    this.connectionStatus = 'pending';
                    this.connectionStatusText = 'Testing connection...';
                    this.resultMessage = '';

                    try {
                        const response = await fetch('{{ url('/settings/backup/test') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        const data = await response.json();
                        
                        if (data.success) {
                            this.connectionStatus = 'healthy';
                            this.connectionStatusText = 'Connected';
                            this.resultMessage = data.message;
                        } else {
                            this.connectionStatus = 'failed';
                            this.connectionStatusText = 'Connection failed';
                            this.resultMessage = data.message;
                        }
                    } catch (error) {
                        this.connectionStatus = 'failed';
                        this.connectionStatusText = 'Connection failed';
                        this.resultMessage = 'Network or client error: ' + error.message;
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }
    </script>
@endsection
