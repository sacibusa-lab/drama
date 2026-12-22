@extends('layouts.admin')
@section('title', 'Roles & Permissions - ' . $appName)
@section('content')
@php
    $permissionKeys = array_keys(\App\Http\Controllers\Admin\RoleController::PERMISSIONS);
@endphp
                <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Roles &amp; Perm…</span>
                <span class="hidden sm:inline">Roles &amp; Permissions</span>
            </span>
            </nav>

    <div x-data="{ createModal: false, editModal: false, activeRole: null }" class="space-y-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Roles & Access Control</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure Spatie RBAC permissions for Super Admin, Admin, Moderator, Editor, and Support.</p>
            </div>

                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs" @click="createModal = true">
        <i data-lucide="shield-plus" class="w-4 h-4"></i>        <span>Create New Role</span>
    </button>
                    </div>

        <!-- Role Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($roles as $role)
                @php($rolePermissions = is_array($role->permissions) ? array_values($role->permissions) : [])
                            <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 flex flex-col justify-between">
    
    <div class="p-6">
        <div>
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                    <i data-lucide="shield" class="w-4 h-4"></i>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-zinc-100">{{ $role->name }}</h3>
                            </div>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-400">
                                {{ $role->users_count }} Users
                            </span>
                        </div>

                        <!-- Permissions summary pills -->
                        <div class="mt-4">
                            <div class="text-[11px] font-semibold uppercase text-slate-400 dark:text-zinc-500 mb-2">Granted Permissions ({{ count($rolePermissions) }})</div>
                            <div class="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto">
                                @foreach($rolePermissions as $permission)
                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/40">
                                        {{ $permission }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-200 dark:border-zinc-800 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">ID: #{{ $role->id }}</span>
                        <div class="flex items-center gap-2">
                            @if($role->id === 1)
                            <span class="text-xs text-slate-400 italic">Protected System Role</span>
                            @else
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-8 px-3 text-xs gap-1.5 bg-zinc-100 hover:bg-zinc-200/80 text-zinc-900 dark:bg-zinc-800 dark:hover:bg-zinc-700/80 dark:text-zinc-50 shadow-xs" @click="activeRole = {{ json_encode(['id' => $role->id, 'name' => $role->name, 'permissions' => $rolePermissions]) }}; editModal = true">
        <i data-lucide="edit-2" class="w-4 h-4"></i>        <span>Edit</span>
    </button>
                                <form method="POST" action="{{ url('/roles/' . $role->id) }}" class="inline" onsubmit="return confirm('Delete this role?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1 text-slate-400 hover:text-rose-500"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            @endif
                        </div>
                    </div>
    </div>
</div>
            @endforeach
                    </div>

        <!-- Create Role Modal -->
        <div x-show="createModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-xl bg-white dark:bg-zinc-900 rounded-xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-zinc-100">Create New Role</h3>
                <form method="POST" action="{{ url('/roles') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Role Name</label>
                        <input type="text" name="name" required placeholder="e.g. Content Manager" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-2">Permissions</label>
                        <div class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto p-2 border border-slate-200 dark:border-zinc-800 rounded-lg">
                            @foreach($permissionKeys as $permission)
                            <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-zinc-300 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $permission }}" class="rounded text-indigo-600">
                                    <span>{{ $permission }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="createModal = false">
                <span>Cancel</span>
    </button>
                        <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Create Role</span>
    </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Role Modal -->
        <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="w-full max-w-xl bg-white dark:bg-zinc-900 rounded-xl shadow-2xl border border-slate-200 dark:border-zinc-800 p-6 space-y-4">
                <h3 class="text-lg font-bold text-slate-900 dark:text-zinc-100">Edit Role</h3>
                <template x-if="activeRole">
                    <form :action="'/roles/' + activeRole.id" method="POST" class="space-y-4">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1">Role Name</label>
                            <input type="text" name="name" :value="activeRole.name" required class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-slate-900 dark:text-zinc-100" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-2">Permissions</label>
                            <div class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto p-2 border border-slate-200 dark:border-zinc-800 rounded-lg">
                                @foreach($permissionKeys as $permission)
                                    <label class="flex items-center gap-2 text-xs text-slate-700 dark:text-zinc-300 cursor-pointer">
                                        <input 
                                            type="checkbox" 
                                            name="permissions[]" 
                                            value="{{ $permission }}" 
                                            :checked="activeRole.permissions.includes('{{ $permission }}')"
                                            class="rounded text-indigo-600"
                                        >
                                        <span>{{ $permission }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3">
                            <button type="button" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-700 dark:text-zinc-300" @click="editModal = false">
                <span>Cancel</span>
    </button>
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
                <span>Save Changes</span>
    </button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
@endsection
