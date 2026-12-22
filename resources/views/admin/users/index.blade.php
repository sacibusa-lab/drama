@extends('layouts.admin')
@section('title', 'User Management - ' . $appName)
@section('content')
@php
    $selectableIds = $users->getCollection()->where('id', '!=', 1)->pluck('id')->implode(',');
@endphp

                <nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">User Managem…</span>
                <span class="hidden sm:inline">User Management</span>
            </span>
            </nav>

    
    <div x-data="{ selectedIds: [], selectAll: false }" class="space-y-6">
        <!-- Header Controls -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Users & Accounts</h1>
                <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Manage mobile app users, web users, VIP members, coin wallets, and pinned staff accounts.</p>
            </div>
            
            <div class="flex items-center gap-3">
                <a href="{{ url('/users/export') }}" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-lg border border-slate-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 text-slate-700 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i> Export CSV
                </a>
                                <a href="{{ url('/users/create') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="user-plus" class="w-4 h-4"></i>        <span>Add New Account</span>
    </a>
                            </div>
        </div>

        <!-- Filters & Search Toolbar -->
        <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50 p-4">
    
    <div class="p-6">
        <form method="GET" action="{{ url('/users') }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                <!-- Search input -->
                <div>
                    <input 
                        type="text" 
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Search code (DR-XXX), name, email, phone..." 
                        class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"
                    />
                </div>

                <!-- Status Filter -->
                <div>
                    <select name="status" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                        <option value="">All Statuses</option>
                                                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    <option value="banned" {{ request('status') === 'banned' ? 'selected' : '' }}>Banned</option>
                                                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                                            </select>
                </div>

                <!-- Role Filter -->
                <div>
                    <select name="role" class="w-full px-3 py-2 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500">
                        <option value="">All Roles</option>
                                                    <option value="Super Admin" {{ request('role') === 'Super Admin' ? 'selected' : '' }}>Super Admin</option>
                                                    <option value="Admin" {{ request('role') === 'Admin' ? 'selected' : '' }}>Admin</option>
                                                    <option value="Moderator" {{ request('role') === 'Moderator' ? 'selected' : '' }}>Moderator</option>
                                            </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full py-2 px-3 text-xs font-semibold bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg transition-colors flex items-center justify-center gap-1.5">
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i> Apply Filters
                    </button>
                    @if(request()->filled('search') || request()->filled('status') || request()->filled('role'))
                    <a href="{{ url('/users') }}" class="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-zinc-300" title="Clear filters">
                        <i data-lucide="x-circle" class="w-4 h-4"></i>
                    </a>
                    @endif
                                    </div>
            </form>
    </div>
</div>

        <!-- Bulk Action Bar -->
        <form id="bulkForm" method="POST" action="{{ url('/users/bulk-action') }}">
            @csrf            <div 
                x-show="selectedIds.length > 0" 
                x-cloak 
                class="flex items-center justify-between p-3 bg-indigo-950/80 border border-indigo-800 rounded-xl text-white text-xs mb-4"
            >
                <div class="flex items-center gap-2 font-medium">
                    <i data-lucide="check-square" class="w-4 h-4 text-indigo-400"></i>
                    <span>Selected <strong x-text="selectedIds.length"></strong> accounts</span>
                </div>
                <div class="flex items-center gap-2">
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="ids[]" :value="id" />
                    </template>
                    <button type="submit" name="action" value="activate" class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-500 rounded text-xs font-semibold">Activate</button>
                    <button type="submit" name="action" value="deactivate" class="px-2.5 py-1 bg-amber-600 hover:bg-amber-500 rounded text-xs font-semibold">Deactivate</button>
                    <button type="submit" name="action" value="ban" class="px-2.5 py-1 bg-rose-600 hover:bg-rose-500 rounded text-xs font-semibold">Ban Account</button>
                    <button type="button" onclick="confirmBulkDeleteUsers()" class="px-2.5 py-1 bg-zinc-800 hover:bg-zinc-700 text-rose-400 rounded text-xs font-semibold">Delete</button>
                    <button id="bulkDeleteSubmit" type="submit" name="action" value="delete" class="hidden"></button>
                </div>
            </div>
        </form>

        
            <!-- Users Data Table -->
            @if($users->isEmpty())
                    <div class="p-12 text-center flex flex-col items-center justify-center bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl">
    <div class="w-12 h-12 rounded-full bg-slate-100 dark:bg-zinc-800 flex items-center justify-center text-slate-400 dark:text-zinc-500 mb-4">
        <i data-lucide="inbox" class="w-6 h-6"></i>
    </div>
    <h4 class="text-base font-semibold text-slate-900 dark:text-zinc-100">No accounts found</h4>
    <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1 max-w-sm">Try adjusting your filter parameters or create a new user account.</p>

            <div class="mt-6">
            <a href="{{ url('/users/create') }}" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs">
        <i data-lucide="plus" class="w-4 h-4"></i>        <span>Add New Account</span>
    </a>
        </div>
    </div>
            @else
<div class="w-full overflow-x-auto lg:overflow-x-visible scrollbar-thin border border-slate-200 dark:border-zinc-800 rounded-xl bg-white dark:bg-zinc-900 shadow-2xs">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[11px] font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">
                        <tr>
                            <th class="p-4 w-10 whitespace-nowrap">
                                <input 
                                    type="checkbox" 
                                    x-model="selectAll" 
                                    @change="selectedIds = selectAll ? [{{ $selectableIds }}] : []"
                                    class="rounded bg-slate-100 dark:bg-zinc-800 border-slate-300 dark:border-zinc-700 text-indigo-600"
                                />
                            </th>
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

                @foreach($users as $u)
                @php
                    $isStaff = in_array($u->role, ['admin', 'super_admin'], true);
                    $isSystemAdmin = $u->id === 1;
                    $isSelf = auth()->id() === $u->id;
                    $statusLabel = user_status_label($u);
                    $statusClass = match ($statusLabel) {
                        'Active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/50',
                        'Banned' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-400 border-rose-200 dark:border-rose-800/50',
                        'Pending' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/50',
                        default => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 border-zinc-200 dark:border-zinc-700',
                    };
                    $provider = $u->provider ?: 'email';
                    $source = $u->signup_source ?: 'Web';
                @endphp
                <tr class="hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 transition-colors {{ $isStaff ? 'bg-indigo-50/20 dark:bg-indigo-950/10' : '' }}">
                    <td class="p-4">
                        <input type="checkbox" value="{{ $u->id }}" x-model="selectedIds"{{ $isSystemAdmin ? ' disabled' : '' }} class="rounded bg-slate-100 dark:bg-zinc-800 border-slate-300 dark:border-zinc-700 text-indigo-600" />
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-start sm:items-center gap-3 min-w-0">
                            @if($isStaff && !$u->avatar)
                            <div class="shrink-0 rounded-full p-[3px] bg-indigo-500 dark:bg-indigo-400">
                                <img src="{{ asset('images/default-avatar.jpg') }}" class="w-8 h-8 sm:w-9 sm:h-9 rounded-full object-cover border-2 border-white dark:border-zinc-900 block" />
                            </div>
                            @else
                            <img src="{{ $u->avatar_url }}" class="w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-full object-cover border border-slate-200 dark:border-zinc-700" />
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-2">
                                    <a href="{{ url('/users/' . $u->id) }}" class="font-bold text-sm sm:text-[15px] text-slate-900 dark:text-zinc-100 hover:text-indigo-600 dark:hover:text-indigo-400 block truncate">{{ $u->name }}</a>
                                    @if($isStaff)
                                    <span class="hidden md:inline-flex shrink-0 items-center px-1.5 py-0.2 rounded bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-wider">Admin</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-1 sm:gap-1.5 mt-0.5">
                                    <span class="shrink-0 font-mono text-[9px] sm:text-[10px] font-bold px-1 sm:px-1.5 py-0.2 rounded bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 border border-slate-200 dark:border-zinc-700 truncate max-w-[48%] sm:max-w-none">{{ $u->uid }}</span>
                                    <span class="text-[10px] sm:text-[11px] text-slate-400 dark:text-zinc-500 truncate">{{ $u->username ? '@' . $u->username : '' }}</span>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-slate-600 dark:text-zinc-400 min-w-0 max-w-[30%]">
                        <div class="truncate text-xs sm:text-sm text-slate-900 dark:text-zinc-100">@if(email_visible($u))<a href="mailto:{{ $u->email }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">{{ $u->email }}</a>@else{{ $u->maskedEmail() }}@endif</div>
                        <div class="text-[10px] sm:text-[11px] text-slate-400 dark:text-zinc-500 truncate mt-0.5">{{ $u->phone ? mask_phone($u->phone) : 'No phone' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if($provider === 'google')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400 border-indigo-200 dark:border-indigo-800/50 text-[10px] px-2 py-0.5">
                                <i data-lucide="key" class="w-3 h-3"></i> Google
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-zinc-100 text-zinc-900 dark:bg-zinc-800 dark:text-zinc-50 border-transparent text-[10px] px-2 py-0.5">
                                <i data-lucide="mail" class="w-3 h-3"></i> Email
                            </span>
                            @endif
                            @if(strtolower($source) === 'app')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-violet-50 text-violet-700 dark:bg-violet-950/60 dark:text-violet-400 border-violet-200 dark:border-violet-800/50 text-[10px] px-2 py-0.5">
                                <i data-lucide="smartphone" class="w-3 h-3"></i> App
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-400 border-sky-200 dark:border-sky-800/50 text-[10px] px-2 py-0.5">
                                <i data-lucide="monitor" class="w-3 h-3"></i> Web
                            </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        @if($isStaff)
                        <span class="text-xs text-slate-400 font-mono italic">— Staff —</span>
                        @else
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50">
                            <i data-lucide="coins" class="w-3.5 h-3.5 text-amber-500"></i>
                            <span>{{ num($u->coins) }}</span>
                        </span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-xs font-medium border whitespace-nowrap {{ $statusClass }}"> {{ $statusLabel }} </span>
                    </td>
                    <td class="px-4 py-3 text-slate-500 text-[11px]"> {{ $u->created_at?->format('M d, Y') }}
                        <div class="text-[10px] text-slate-400">{{ $u->created_at?->diffForHumans() }}</div>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            @if(!$isSystemAdmin)
                            <!-- One-Click Ban / Unban Button -->
                            <form method="POST" action="{{ url('/users/' . $u->id . '/toggle-ban') }}" class="inline">
                                @csrf
                                <button type="submit" class="p-1.5 rounded-lg transition-colors {{ $u->is_banned ? 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950 hover:bg-emerald-100' : 'text-amber-600 bg-amber-50 dark:bg-amber-950 hover:bg-amber-100' }}" title="{{ $u->is_banned ? 'Unban User' : 'Ban User' }}" >
                                    <i data-lucide="{{ $u->is_banned ? 'user-check' : 'user-x' }}" class="w-4 h-4"></i>
                                </button>
                            </form>
                            @endif
                            <a href="{{ url('/users/' . $u->id) }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="View details">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                            <a href="{{ url('/users/' . $u->id . '/edit') }}" class="p-1.5 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400" title="Edit">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </a>
                            @if(!$isSystemAdmin)
                            <form method="POST" action="{{ url('/users/' . $u->id) }}" class="inline delete-user-form-{{ $u->id }}">
                                @csrf
                                @method('DELETE')
                                <button type="button" onclick="confirmDeleteUser({{ $u->id }}, '{{ str_replace("'", "\\'", $u->name) }}')" class="p-1.5 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
</tbody>
                </table>
            </div>

                <!-- Pagination Links -->
                <div class="mt-4">{{ $users->links() }}</div>
            @endif
        </div>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function confirmBulkDeleteUsers() {
            const count = document.getElementById('bulkForm').querySelectorAll('input[name="ids[]"]').length;
            Swal.fire({
                title: 'Delete Selected Users?',
                text: `You have selected ${count} user(s) to delete. System admin cannot be deleted.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel',
                background: document.documentElement.classList.contains('dark') ? '#18181b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f4f4f5' : '#18181b'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('bulkDeleteSubmit').click();
                }
            });
        }

        function confirmDeleteUser(id, name) {
            Swal.fire({
                title: 'Delete User?',
                text: `You are about to delete "${name}". This will soft-delete the account.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel',
                background: document.documentElement.classList.contains('dark') ? '#18181b' : '#ffffff',
                color: document.documentElement.classList.contains('dark') ? '#f4f4f5' : '#18181b'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.querySelector(`.delete-user-form-${id}`).submit();
                }
            });
        }
    </script>
@endsection
