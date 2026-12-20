@extends('layouts.admin')
@section('title', 'Push Notifications - ' . $appName)
@section('content')
<div class="max-w-5xl mx-auto space-y-6 pb-16" x-data="{ targetType: 'all', userSearch: '', userId: '', users: @js($users->map(fn ($u) => ['id' => $u->id, 'label' => $u->name . ' (' . $u->email . ')'])) }">
    <div>
        <div class="text-[11px] text-slate-400 font-medium mb-1">Home / Push Notifications</div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-zinc-100">Push Notifications</h1>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Firebase Push Notifications Manager</p>
        <p class="text-xs text-slate-500 dark:text-zinc-400 mt-1">Configure Firebase Cloud Messaging credentials in Settings to dispatch push notifications to platform subscribers.</p>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-5">
        <h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Compose Push Message</h2>
        <form method="POST" action="{{ url('/settings/push-notifications') }}" class="space-y-4">@csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Target Audience</label>
                    <select name="target_type" x-model="targetType" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm">
                        <option value="all">All Registered Devices</option>
                        <option value="web">Web Devices Only (Coming soon)</option>
                        <option value="mobile">Mobile Devices Only</option>
                        <option value="specific">Specific User Device</option>
                    </select>
                </div>
                <div x-show="targetType === 'specific'" x-cloak x-data="{ open: false }" class="relative">
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Select User Recipient</label>
                    <input type="hidden" name="target_user_id" x-model="userId">
                    <button type="button" @click="open = !open" class="w-full px-3 py-2 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg text-sm text-left"><span x-text="userId ? (users.find(u => u.id == userId)?.label || 'Selected user') : 'Search and select user...'"></span></button>
                    <div x-show="open" @click.outside="open = false" class="absolute z-30 w-full mt-1 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl shadow-lg max-h-60 overflow-y-auto p-2">
                        <input type="text" x-model="userSearch" placeholder="Search users..." class="w-full px-2 py-1.5 mb-1 text-xs bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-lg">
                        <div class="divide-y divide-slate-100 dark:divide-zinc-800 text-xs">
                            <template x-for="u in users.filter(u => u.label.toLowerCase().includes(userSearch.toLowerCase()))" :key="u.id">
                                <button type="button" @click="userId = u.id; open = false" class="block w-full text-left px-2 py-1.5 hover:bg-slate-50 dark:hover:bg-zinc-800" x-text="u.label"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Notification Title</label><input type="text" name="title" value="{{ old('title') }}" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Message / Body Description</label><textarea name="message" rows="3" required class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm">{{ old('message') }}</textarea></div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Rich Image URL (Optional)</label><input type="url" name="image_url" value="{{ old('image_url') }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
                <div><label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Click Action Link URL (Optional)</label><input type="url" name="action_url" value="{{ old('action_url') }}" class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-zinc-950 border border-slate-200 dark:border-zinc-800 rounded-xl text-sm"></div>
            </div>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Send Push Notification</button></div>
        </form>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl p-6 space-y-4">
        <div><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">Smart Notifications</h2><p class="text-xs text-slate-500 mt-1">Sent automatically to each user (inbox + push), in the default language. Texts: Admin → Languages, keys starting with <code class="font-mono">push_</code>.</p></div>
        <form method="POST" action="{{ url('/settings/push-notifications/smart') }}" class="space-y-3">@csrf
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 dark:border-zinc-800 p-3"><input type="checkbox" name="new_episode" value="1" {{ $smart['new_episode'] ? 'checked' : '' }} class="rounded mt-1"><span><span class="block text-sm font-semibold">New episodes</span><span class="block text-xs text-slate-500">About 2 minutes after episodes are added to a series the user saved in My List or is watching. Episodes added together arrive as one notification.</span></span></label>
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 dark:border-zinc-800 p-3"><input type="checkbox" name="continue_watching" value="1" {{ $smart['continue_watching'] ? 'checked' : '' }} class="rounded mt-1"><span><span class="block text-sm font-semibold">Continue watching</span><span class="block text-xs text-slate-500">2 days after the user stopped in the middle of a series.</span></span></label>
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 dark:border-zinc-800 p-3"><input type="checkbox" name="vip_expiry" value="1" {{ $smart['vip_expiry'] ? 'checked' : '' }} class="rounded mt-1"><span><span class="block text-sm font-semibold">VIP expiring</span><span class="block text-xs text-slate-500">3 days before the VIP membership ends.</span></span></label>
            <p class="text-[11px] text-slate-500">Needs the Laravel scheduler cron on the server, every minute: <code class="font-mono">* * * * * php artisan schedule:run</code>. On your own computer keep <code class="font-mono">php artisan schedule:work</code> running. Push also needs Firebase (Settings → Firebase) and a user who allowed notifications in the app.</p>
            <div class="flex justify-end"><button type="submit" class="rounded-md bg-zinc-900 dark:bg-zinc-50 text-zinc-50 dark:text-zinc-900 text-sm font-medium h-9 px-5">Save</button></div>
        </form>
    </div>

    <div class="bg-white dark:bg-zinc-900/90 border border-slate-200 dark:border-zinc-800 rounded-2xl overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-zinc-800"><h2 class="text-sm font-bold text-slate-900 dark:text-zinc-100">FCM Dispatch History Log</h2></div>
        <div class="overflow-x-auto"><table class="w-full text-left text-xs">
            <thead class="bg-slate-50 dark:bg-zinc-900/80 border-b border-slate-200 dark:border-zinc-800 text-[10px] uppercase font-semibold text-slate-400"><tr><th class="px-4 py-3">Title &amp; Message</th><th class="px-4 py-3">Audience</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Sent At</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
            <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($notifications as $n)
                <tr>
                    <td class="px-4 py-3 max-w-md"><div class="font-semibold">{{ $n->title }}</div><div class="text-[11px] text-slate-500 line-clamp-2">{{ $n->body }}</div></td>
                    <td class="px-4 py-3">{{ $n->audience }}@if($n->user)<span class="block text-[10px] text-slate-400">{{ $n->user->name }}</span>@endif</td>
                    <td class="px-4 py-3"><span class="rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 px-2 py-0.5 text-[10px] font-semibold">{{ $n->status }}</span></td>
                    <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $n->sent_at?->format('M d, Y H:i') ?? $n->created_at?->format('M d, Y H:i') }}</td>
                    <td class="px-4 py-3 text-right"><form method="POST" action="{{ url('/settings/push-notifications/' . $n->id) }}" onsubmit="return confirm('Delete this notification log?')">@csrf @method('DELETE')<button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form></td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No push notifications sent yet.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if($notifications->hasPages())<div class="p-4 border-t border-slate-200 dark:border-zinc-800">{{ $notifications->links() }}</div>@endif
    </div>
</div>
@endsection
