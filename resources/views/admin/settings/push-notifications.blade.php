@extends('layouts.admin')
@section('title', 'Push Notifications - ' . $appName)
@section('content')
<nav class="flex flex-wrap items-center gap-1 sm:gap-2 text-xs sm:text-sm text-slate-500 dark:text-zinc-400 mb-4 sm:mb-6 break-words">
    <a href="{{ url('/dashboard') }}" class="hover:text-zinc-950 dark:hover:text-zinc-50 flex items-center gap-1 shrink-0">
        <i data-lucide="home" class="w-3 h-3 sm:w-3.5 sm:h-3.5"></i>
        <span class="hidden sm:inline">Home</span>
    </a>

            <i data-lucide="chevron-right" class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-slate-300 dark:text-zinc-600 shrink-0"></i>
                            <span class="text-slate-900 dark:text-zinc-100 font-semibold max-w-[140px] sm:max-w-none truncate sm:whitespace-normal align-baseline">
                <span class="sm:hidden">Push Notific…</span>
                <span class="hidden sm:inline">Push Notifications</span>
            </span>
            </nav>

    <div x-data="pushForm()" class="space-y-8">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Firebase Push Notifications Manager</h1>
            <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure Firebase Cloud Messaging credentials in Settings to dispatch push notifications to platform subscribers.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Form Input Section -->
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                    <div class="px-6 pt-6 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Compose Push Message</h3>
                        </div>
                    </div>

                    <div class="p-6">
                        <form method="POST" action="{{ url('/settings/push-notifications') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Target Audience</label>
                                <select name="target_type" x-model="targetType" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" >
                                    <option value="all">All Registered Devices</option>
                                    <option value="web" disabled>Web Devices Only (Coming soon)</option>
                                    <option value="mobile">Mobile Devices Only</option>
                                    <option value="specific_user">Specific User Device</option>
                                </select>
                            </div>

                            <!-- Specific User Dropdown selector (x-show if specific_user is selected) -->
                            <div x-show="targetType === 'specific_user'" x-cloak class="space-y-2">
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300">Select User Recipient</label>
                                <div class="relative">
                                    <input type="text" x-model="userQuery" placeholder="Search by name or email..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                                    <div x-show="filteredUsers.length > 0" class="absolute z-50 w-full mt-1 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl shadow-lg max-h-60 overflow-y-auto divide-y divide-slate-100 dark:divide-zinc-800" >
                                        <template x-for="user in filteredUsers" :key="user.id">
                                            <div @click="selectUser(user)" class="p-2.5 hover:bg-indigo-50/50 dark:hover:bg-indigo-950/20 cursor-pointer transition-colors" >
                                                <div class="text-xs font-bold text-slate-900 dark:text-zinc-100" x-text="user.name"></div>
                                                <div class="text-[10px] text-slate-500" x-text="user.email"></div>
                                                <template x-if="!user.fcm_token">
                                                    <div class="text-[9px] text-rose-500 font-bold mt-0.5">No registered FCM token</div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                <!-- Selected User Indicator -->
                                <div x-show="selectedUser" class="p-3 bg-indigo-50/40 dark:bg-indigo-950/10 border border-indigo-100 dark:border-indigo-950/30 rounded-xl flex items-center justify-between">
                                    <div>
                                        <span class="text-xs font-bold text-indigo-650 dark:text-indigo-400 block" x-text="selectedUser?.name"></span>
                                        <span class="text-[10px] text-slate-550 block" x-text="selectedUser?.email"></span>
                                    </div>
                                    <button type="button" @click="clearSelectedUser()" class="text-slate-400 hover:text-rose-600 transition-colors">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <input type="hidden" name="target_user_id" :value="selectedUser?.id || ''" />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Notification Title</label>
                                <input type="text" name="title"@if (old('title') !== null) value="{{ old('title') }}"@endif required placeholder="Enter short engaging title..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Message / Body Description</label>
                                <textarea name="message" required rows="4" placeholder="Write the complete notification message body..." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" >{{ old('message') }}</textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Rich Image URL (Optional)</label>
                                <input type="url" name="image_url"@if (old('image_url') !== null) value="{{ old('image_url') }}"@endif placeholder="https://example.com/notification-banner.jpg" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Click Action Link URL (Optional)</label>
                                <input type="url" name="action_url"@if (old('action_url') !== null) value="{{ old('action_url') }}"@endif placeholder="https://dramereel.com/series/epic-drama" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                            </div>

                            <div class="pt-2">
                                <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs w-full py-3 justify-center">
                                    <i data-lucide="send" class="w-4 h-4"></i> <span>Send Push Notification</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                    <div class="px-6 pt-6 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Web Push (installed site)</h3>
                            <p class="text-xs text-slate-500 dark:text-zinc-400">{{ $webSubscribers }} browser subscriber(s) · {{ $webPushReady ? 'Ready' : 'Not configured' }}</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-4">
                        @if(! $webPushReady)
                            <p class="text-xs text-amber-600 dark:text-amber-400">Enable web push and save the keys in <a href="{{ url('/settings?tab=pwa') }}" class="underline font-medium">Settings &rarr; Web App (PWA)</a> first.</p>
                        @endif
                        <form method="POST" action="{{ url('/settings/push-notifications/web') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Title</label>
                                <input type="text" name="title" required maxlength="120" placeholder="New episode is live" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Message</label>
                                <textarea name="message" required maxlength="500" rows="3" placeholder="Episode 3 of Shadow Reborn is out — watch it now." class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500"></textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase text-slate-700 dark:text-zinc-300 mb-1.5">Link</label>
                                <input type="text" name="url" maxlength="500" placeholder="/watch/your-slug or leave empty for home" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm text-slate-900 dark:text-zinc-100 focus:outline-none focus:border-indigo-500" />
                            </div>
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-sm font-semibold bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900">
                                <i data-lucide="send" class="w-4 h-4"></i><span>Send to {{ $webSubscribers }} subscriber(s)</span>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                    <div class="px-6 pt-6 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">Smart Notifications</h3>
                        </div>
                    </div>

                    <div class="p-6">
                        <form method="POST" action="{{ url('/settings/push-notifications/smart') }}" class="space-y-3">
                            @csrf
                            <p class="text-xs text-slate-500 dark:text-zinc-500">Sent automatically to each user (inbox + push), in the default language. Texts: Admin &rarr; Languages, keys starting with <code class="font-mono">push_</code>.</p>
                            <label class="flex items-start gap-3 px-3.5 py-3 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl">
                                <input type="checkbox" name="new_episode" value="1" class="mt-0.5 w-5 h-5 rounded" @checked($smart['new_episode'])>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900 dark:text-zinc-100">New episodes</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-zinc-500 mt-0.5">About 2 minutes after episodes are added to a series the user saved in My List or is watching. Episodes added together arrive as one notification.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-3 px-3.5 py-3 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl">
                                <input type="checkbox" name="continue_watching" value="1" class="mt-0.5 w-5 h-5 rounded" @checked($smart['continue_watching'])>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900 dark:text-zinc-100">Continue watching</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-zinc-500 mt-0.5">2 days after the user stopped in the middle of a series.</span>
                                </span>
                            </label>
                            <label class="flex items-start gap-3 px-3.5 py-3 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl">
                                <input type="checkbox" name="vip_expiry" value="1" class="mt-0.5 w-5 h-5 rounded" @checked($smart['vip_expiry'])>
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900 dark:text-zinc-100">VIP expiring</span>
                                    <span class="block text-[11px] text-slate-500 dark:text-zinc-500 mt-0.5">3 days before the VIP membership ends.</span>
                                </span>
                            </label>
                            <p class="text-[11px] text-slate-500 dark:text-zinc-500">Needs the Laravel scheduler cron on the server, every minute: <code class="font-mono">* * * * * php artisan schedule:run</code>. On your own computer keep <code class="font-mono">php artisan schedule:work</code> running. Push also needs Firebase (Settings &rarr; Firebase) and a user who allowed notifications in the app.</p>
                            <button type="submit" class="inline-flex items-center justify-center whitespace-nowrap font-medium transition-colors rounded-md focus:outline-none focus-visible:ring-[3px] focus-visible:ring-zinc-400/50 disabled:opacity-50 disabled:pointer-events-none h-9 px-4 py-2 text-sm gap-2 bg-zinc-900 hover:bg-zinc-900/90 text-zinc-50 dark:bg-zinc-50 dark:hover:bg-zinc-50/90 dark:text-zinc-900 shadow-xs w-full py-2.5 justify-center">
                                <span>Save</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right History Log Table Section -->
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 rounded-xl shadow-xs overflow-hidden text-zinc-950 dark:text-zinc-50">
                    <div class="px-6 pt-6 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <h3 class="text-base font-semibold leading-none tracking-tight text-zinc-950 dark:text-zinc-50">FCM Dispatch History Log</h3>
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-zinc-800 text-[11px] font-semibold text-slate-450 uppercase tracking-wider">
                                        <th class="py-3 px-4">Title & Message</th>
                                        <th class="py-3 px-4">Audience</th>
                                        <th class="py-3 px-4">Status</th>
                                        <th class="py-3 px-4">Sent At</th>
                                        <th class="py-3 px-4 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                                    @forelse($notifications as $n)
                                        @php
                                            $audienceClass = match ($n->audience) {
                                                'Mobile Only' => 'bg-purple-50 dark:bg-purple-950/20 text-purple-600 dark:text-purple-400',
                                                'Web Only' => 'bg-sky-50 dark:bg-sky-950/20 text-sky-600 dark:text-sky-400',
                                                'Specific User' => 'bg-indigo-50 dark:bg-indigo-950/20 text-indigo-600 dark:text-indigo-400',
                                                default => 'bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300',
                                            };
                                            $dispatched = strcasecmp((string) $n->status, 'Dispatched') === 0;
                                        @endphp
                                        <tr class="hover:bg-slate-50/50 dark:hover:bg-zinc-900/20 transition-colors">
                                            <td class="py-3.5 px-4 max-w-xs">
                                                <div class="font-bold text-slate-900 dark:text-zinc-100 truncate">{{ $n->title }}</div>
                                                <div class="text-slate-500 dark:text-zinc-400 line-clamp-1 mt-0.5">{{ $n->body }}</div>
                                            </td>
                                            <td class="py-3.5 px-4">
                                                <span class="px-2 py-0.5 rounded-md {{ $audienceClass }} font-medium text-[10px]">{{ $n->audience }}</span>
                                            </td>
                                            <td class="py-3.5 px-4">
                                                <span class="px-2 py-0.5 rounded-md {{ $dispatched ? 'bg-emerald-50 dark:bg-emerald-950/20 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/20 text-amber-600 dark:text-amber-400' }} font-bold text-[10px] uppercase inline-flex items-center gap-1">
                                                    <i data-lucide="{{ $dispatched ? 'check' : 'clock' }}" class="w-2.5 h-2.5"></i> {{ $n->status }}
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-4 text-slate-500 whitespace-nowrap">
                                                {{ ($n->sent_at ?? $n->created_at)?->format('M d, Y H:i') }}
                                            </td>
                                            <td class="py-3.5 px-4 text-right">
                                                <form method="POST" action="{{ url('/settings/push-notifications/' . $n->id) }}" class="inline" onsubmit="return confirm('Are you sure you want to delete this log entry?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-zinc-800 transition-colors">
                                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-8 px-4 text-center text-slate-400">No push notifications sent yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $notifications->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function pushForm() {
            return {
                targetType: 'all',
                userQuery: '',
                selectedUser: null,
                allUsers: @js($users, JSON_UNESCAPED_UNICODE),

                get filteredUsers() {
                    if (!this.userQuery.trim()) return [];
                    const q = this.userQuery.toLowerCase();
                    return this.allUsers.filter(u =>
                        (u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q)) &&
                        u.id !== this.selectedUser?.id
                    ).slice(0, 5);
                },

                selectUser(user) {
                    this.selectedUser = user;
                    this.userQuery = '';
                },

                clearSelectedUser() {
                    this.selectedUser = null;
                }
            };
        }
    </script>
@endsection
