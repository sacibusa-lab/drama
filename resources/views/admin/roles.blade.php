@extends('layouts.admin')
@section('title', 'Roles & Permissions - ' . $appName)
@section('content')
@php $permissions = \App\Http\Controllers\Admin\RoleController::PERMISSIONS; @endphp
<div x-data="{ createOpen: false, editOpen: false, edit: { id: null, name: '', permissions: [] }, openEdit(role) { this.edit = role; this.editOpen = true; } }" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / Roles &amp; Permissions</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Roles &amp; Permissions</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Roles &amp; Access Control</p><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure Spatie RBAC permissions for Super Admin, Admin, Moderator, Editor, and Support.</p></div>
        <button type="button" @click="createOpen = true" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold px-3.5 py-2"><i data-lucide="plus" class="w-4 h-4"></i>Create New Role</button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($roles as $role)
        <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-5 flex flex-col gap-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-zinc-100">{{ $role->name }}</h2>
                    <div class="text-xs text-slate-500 mt-1">{{ $role->users_count }} {{ $role->users_count === 1 ? 'User' : 'Users' }}</div>
                </div>
                <span class="rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-300 px-2.5 py-1 text-[10px] font-bold">ID: #{{ $role->id }}</span>
            </div>
            <div>
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Granted Permissions ({{ count($role->permissions ?? []) }})</div>
                <div class="flex flex-wrap gap-1.5">
                    @forelse($role->permissions ?? [] as $perm)
                    <span class="rounded-md bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 px-2 py-0.5 text-[10px] font-mono">{{ $perm }}</span>
                    @empty
                    <span class="text-[11px] text-slate-400">No permissions assigned</span>
                    @endforelse
                </div>
            </div>
            <div class="mt-auto pt-3 border-t border-slate-100 dark:border-zinc-800 flex items-center justify-between gap-2">
                @if($role->id === 1)
                    <span class="text-[11px] font-semibold text-slate-400">Protected System Role</span>
                @else
                    <div class="flex items-center gap-2">
                        <button type="button" @click="openEdit(@js(['id' => $role->id, 'name' => $role->name, 'permissions' => $role->permissions ?? []]))" class="px-2.5 py-1.5 rounded-md bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-[11px] font-semibold">Edit</button>
                        <form method="POST" action="{{ url('/roles/' . $role->id) }}" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')<button type="submit" class="px-2.5 py-1.5 rounded-md text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/30 text-[11px] font-semibold">Delete</button></form>
                    </div>
                    <span class="text-[10px] text-slate-400 font-mono">#{{ $role->slug }}</span>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="createOpen = false">
        <div class="relative w-full max-w-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4 my-8" @click.outside="createOpen = false">
            <div class="flex items-center justify-between"><h2 class="text-base font-bold text-slate-900 dark:text-zinc-100">Create New Role</h2><button type="button" @click="createOpen = false" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" action="{{ url('/roles') }}" class="space-y-4">@csrf
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Role Name <span class="text-rose-500">*</span></label><input name="name" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Permissions</label><div class="grid grid-cols-2 gap-2">@foreach($permissions as $key => $label)<label class="flex items-center gap-2 text-xs text-slate-700 dark:text-zinc-300"><input type="checkbox" name="permissions[]" value="{{ $key }}" class="rounded">{{ $key }}</label>@endforeach</div></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="createOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Create Role</button></div>
            </form>
        </div>
    </div>

    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs overflow-y-auto" @keydown.escape.window="editOpen = false">
        <div class="relative w-full max-w-lg bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4 my-8" @click.outside="editOpen = false">
            <div class="flex items-center justify-between"><h2 class="text-base font-bold text-slate-900 dark:text-zinc-100">Edit Role</h2><button type="button" @click="editOpen = false" class="text-slate-400 hover:text-slate-900"><i data-lucide="x" class="w-4 h-4"></i></button></div>
            <form method="POST" :action="'{{ url('/roles') }}/' + edit.id" class="space-y-4">@csrf @method('PUT')
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-1.5">Role Name <span class="text-rose-500">*</span></label><input name="name" x-model="edit.name" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
                <div><label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-zinc-300 mb-2">Permissions</label><div class="grid grid-cols-2 gap-2">@foreach($permissions as $key => $label)<label class="flex items-center gap-2 text-xs text-slate-700 dark:text-zinc-300"><input type="checkbox" name="permissions[]" value="{{ $key }}" :checked="edit.permissions.includes('{{ $key }}')" class="rounded">{{ $key }}</label>@endforeach</div></div>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="editOpen = false" class="rounded-md bg-slate-100 dark:bg-zinc-800 text-sm font-medium h-9 px-4">Cancel</button><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-4">Save Changes</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
