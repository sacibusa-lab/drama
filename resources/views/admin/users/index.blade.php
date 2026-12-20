@extends('layouts.admin')
@section('title', 'User Management - ' . $appName)
@section('content')
@php $allIds = $users->pluck('id')->values(); @endphp
<div x-data="{ selectedIds: [], toggle(id) { this.selectedIds.includes(id) ? this.selectedIds = this.selectedIds.filter(x => x !== id) : this.selectedIds.push(id); }, selectAll: false, bulkDelete() { if (this.selectedIds.length && confirm('Delete ' + this.selectedIds.length + ' selected account(s)? This cannot be undone.')) document.getElementById('bulkDeleteSubmit').click(); } }" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div><div class="text-[11px] text-slate-400 font-medium mb-1">Home / User Management</div><h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">User Management</h1><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Users &amp; Accounts</p><p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage mobile app users, web users, VIP members, coin wallets, and pinned staff accounts.</p></div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('/users/export') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800"><i data-lucide="download" class="w-3.5 h-3.5"></i>Export CSV</a>
            <a href="{{ url('/users/create') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white"><i data-lucide="user-plus" class="w-3.5 h-3.5"></i>Add New Account</a>
        </div>
    </div>

    <form method="GET" action="{{ url('/users') }}" class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-xl p-4 flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-[180px]"><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Search</label><input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, UID, email, username..." class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Status</label><select name="status" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="">All Statuses</option>@foreach(['active'=>'Active','inactive'=>'Inactive','banned'=>'Banned','pending'=>'Pending'] as $v=>$l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach</select></div>
        <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Role</label><select name="role" class="px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg"><option value="">All Roles</option>@foreach($roles as $role)<option value="{{ $role->slug }}" @selected(request('role') === $role->slug)>{{ $role->name }}</option>@endforeach</select></div>
        <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">Apply Filters</button>
    </form>

    <form id="bulkForm" method="POST" action="{{ url('/users/bulk-action') }}">@csrf
        <div x-show="selectedIds.length > 0" x-cloak class="flex items-center justify-between p-3 bg-indigo-950/80 border border-indigo-800 rounded-xl text-white text-xs mb-4">
            <div class="flex items-center gap-2 font-medium"><i data-lucide="check-square" class="w-4 h-4 text-indigo-400"></i><span>Selected <strong x-text="selectedIds.length"></strong> accounts</span></div>
            <div class="flex items-center gap-2">
                <template x-for="id in selectedIds" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
                <button type="submit" name="action" value="activate" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 rounded text-xs font-semibold">Activate</button>
                <button type="submit" name="action" value="deactivate" class="px-2.5 py-1 bg-amber-600 hover:bg-amber-500 rounded text-xs font-semibold">Deactivate</button>
                <button type="submit" name="action" value="ban" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-500 rounded text-xs font-semibold">Ban Account</button>
                <button type="button" @click="bulkDelete()" class="px-2.5 py-1 bg-zinc-800 hover:bg-zinc-700 text-rose-400 rounded text-xs font-semibold">Delete</button>
                <button id="bulkDeleteSubmit" type="submit" name="action" value="delete" class="hidden"></button>
            </div>
        </div>

        <div class="w-full overflow-x-auto scrollbar-thin border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900 shadow-2xs">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                    <tr>
                        <th class="p-4 w-10 whitespace-nowrap"><input type="checkbox" x-model="selectAll" @change="selectedIds = selectAll ? @js($allIds) : []" class="rounded bg-slate-100 dark:bg-zinc-800 border-slate-300 dark:border-zinc-700 text-indigo-600"></th>
                        <th class="px-4 py-3.5 whitespace-nowrap">User UID / Name</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Contact</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Sign Up</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Coins Wallet</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Status</th>
                        <th class="px-4 py-3.5 whitespace-nowrap">Joined Date</th>
                        <th class="px-4 py-3.5 text-right whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800/60 text-slate-700 dark:text-zinc-300">
                    @forelse($users as $u)
                    @php $statusLabel = user_status_label($u); $statusClass = $statusLabel === 'Active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50' : ($statusLabel === 'Banned' ? 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800/50' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300 border-zinc-200 dark:border-zinc-700'); @endphp
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors">
                        <td class="p-4"><input type="checkbox" :checked="selectedIds.includes({{ $u->id }})" @change="toggle({{ $u->id }})" class="rounded bg-slate-100 dark:bg-zinc-800 border-slate-300 dark:border-zinc-700 text-indigo-600"></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <img src="{{ $u->avatar_url }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-zinc-700" alt="">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 dark:text-zinc-100 truncate">{{ $u->name }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-zinc-400 truncate">{{ $u->role && $u->role !== 'user' ? ucwords(str_replace('_', ' ', $u->role)) : 'User' }}</div>
                                    <div class="text-[10px] font-mono text-slate-400 truncate">{{ $u->uid }} @if($u->username) · {{ '@' . $u->username }} @endif</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3"><div class="text-xs text-slate-700 dark:text-zinc-300 truncate">{{ $u->maskedEmail() }}</div><div class="text-[10px] sm:text-[11px] text-slate-400 dark:text-zinc-500 truncate mt-0.5">{{ mask_phone($u->phone) }}</div></td>
                        <td class="px-4 py-3"><div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50"><i data-lucide="{{ $u->provider === 'google' ? 'globe' : ($u->provider === 'apple' ? 'apple' : 'mail') }}" class="w-3 h-3"></i>{{ ucfirst($u->provider ?: 'email') }}</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400 border border-sky-200 dark:border-sky-800/50"><i data-lucide="{{ strtolower($u->signup_source) === 'app' ? 'smartphone' : 'monitor' }}" class="w-3 h-3"></i>{{ $u->signup_source ?: 'Web' }}</span>
                        </div></td>
                        <td class="px-4 py-3">@if($u->role && $u->role !== 'user')<span class="text-xs text-slate-400 font-mono italic">— Staff —</span>@else<span class="font-semibold text-xs">{{ num($u->coins) }}</span>@endif</td>
                        <td class="px-4 py-3"><span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium border {{ $statusClass }}">{{ $statusLabel }}</span></td>
                        <td class="px-4 py-3 text-slate-500 text-[11px]">{{ $u->created_at?->format('M d, Y') }}<div class="text-[10px] text-slate-400">{{ $u->created_at?->diffForHumans() }}</div></td>
                        <td class="px-4 py-3 text-right"><div class="flex items-center justify-end gap-1">
                            <form method="POST" action="{{ url('/users/' . $u->id . '/toggle-ban') }}" class="inline">@csrf<button type="submit" class="p-1.5 rounded-lg transition-colors {{ $u->is_banned ? 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950 hover:bg-emerald-100' : 'text-amber-600 bg-amber-50 dark:bg-amber-950 hover:bg-amber-100' }}" title="{{ $u->is_banned ? 'Unban User' : 'Ban User' }}"><i data-lucide="{{ $u->is_banned ? 'user-check' : 'user-x' }}" class="w-4 h-4"></i></button></form>
                            <a href="{{ url('/users/' . $u->id) }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="View details"><i data-lucide="eye" class="w-4 h-4"></i></a>
                            <a href="{{ url('/users/' . $u->id . '/edit') }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Edit"><i data-lucide="edit-3" class="w-4 h-4"></i></a>
                            <form method="POST" action="{{ url('/users/' . $u->id) }}" class="inline" onsubmit="return confirm({{ Illuminate\Support\Js::from('Delete user ' . $u->name . '? This cannot be undone.') }})">@csrf @method('DELETE')<button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400" title="Delete"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                        </div></td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No users found matching your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
        <div>Showing <span class="font-semibold">{{ $users->firstItem() ?? 0 }}</span> to <span class="font-semibold">{{ $users->lastItem() ?? 0 }}</span> of <span class="font-semibold">{{ $users->total() }}</span> results</div>
        {{ $users->links() }}
    </div>
</div>
@endsection
