@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')
@section('head')
<style>
@php echo file_get_contents(resource_path('views/public/partials/my-account-style.css')); @endphp
</style>
@endsection
@section('content')
@php
    $secret = $user->two_factor_secret['secret'] ?? '';
    $otpauth = 'otpauth://totp/' . rawurlencode($appName . ':' . $user->email) . '?secret=' . $secret . '&issuer=' . rawurlencode($appName);
    $twoFaEnabled = (bool) $user->two_factor_confirmed_at;
@endphp
<div x-data="{ activeNav: 'wallet', activeTab: 'transactions' }" class="site-container pt-8 sm:pt-10 pb-16">
    <div class="dr-account-grid">
        <div class="space-y-4 w-full">
            <div class="p-4 sm:p-5 dr-sidebar-card flex items-center justify-between gap-3.5">
                <div class="flex items-center gap-3.5 min-w-0 flex-1">
                    <div class="dr-avatar-wrapper" style="width:50px;height:50px;min-width:50px;min-height:50px;max-width:50px;max-height:50px;flex-shrink:0;">
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="dr-avatar-img border border-white/10 {{ $user->isVip() ? 'ring-2 ring-amber-400/90 shadow-[0_0_12px_rgba(251,191,36,0.3)]' : '' }}" style="width:50px;height:50px;min-width:50px;min-height:50px;border-radius:9999px;object-fit:cover;" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-sm sm:text-base font-bold text-white Outfit truncate">{{ $user->name }}</h2>
                        <p class="text-[11px] text-zinc-400 font-mono mt-0.5">UID {{ $user->uid }}</p>
                        @if($user->isVip())<span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-400 mt-0.5"><i data-lucide="crown" class="w-3 h-3"></i>Vip 7 day</span>@endif
                    </div>
                </div>
                <button @click="activeNav = 'profile'" type="button" class="p-2 rounded-xl bg-white/5 hover:bg-white/10 text-zinc-400 hover:text-white transition-colors shrink-0" title="Edit profile"><i data-lucide="user-cog" class="w-4 h-4"></i></button>
            </div>
            <div class="p-4 sm:p-5 dr-sidebar-card space-y-4">
                <div class="text-xs font-medium text-zinc-400">Account Balance</div>
                <div class="grid grid-cols-2 divide-x divide-white/10 py-1 rtl:divide-x-reverse">
                    <div class="pr-4"><div class="flex items-center gap-2 text-white font-bold text-lg sm:text-xl"><span class="w-5 h-5 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center text-xs font-black">¢</span><span>{{ num($user->coins) }}</span></div><span class="text-xs text-zinc-400 mt-1 block font-medium">Coins</span></div>
                    <div class="pl-4"><div class="flex items-center gap-2 text-white font-bold text-lg sm:text-xl"><span class="w-5 h-5 rounded-full bg-amber-500/10 text-amber-300 flex items-center justify-center text-xs font-black">★</span><span>{{ num($user->bonus_coins) }}</span></div><span class="text-xs text-zinc-400 mt-1 block font-medium">Bonus</span></div>
                </div>
                <a href="{{ url('/wallet') }}" class="w-full py-2.5 sm:py-3 bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-bold rounded-xl transition-all shadow-lg shadow-rose-600/25 flex items-center justify-center gap-2">Top Up</a>
            </div>
            <div class="p-2 dr-sidebar-card space-y-1">
                @php
                    $navs = [
                        ['wallet','wallet','Wallet', null],
                        ['mylist','bookmark','My List', $favorites->count()],
                        ['history','history','History', $histories->count()],
                        ['profile','user-cog','Profile Settings', null],
                        ['security','shield-check','Security & 2FA', null],
                    ];
                @endphp
                @foreach($navs as [$key,$icon,$label,$count])
                <button type="button" @click="activeNav = '{{ $key }}'" :class="activeNav === '{{ $key }}' ? 'bg-[#291316] text-rose-500 font-semibold' : 'text-zinc-400 hover:text-white hover:bg-white/[0.04] font-medium'" class="w-full px-4 py-3 rounded-xl flex items-center justify-between gap-3 text-xs sm:text-sm transition-colors text-left">
                    <span class="flex items-center gap-3"><i data-lucide="{{ $icon }}" class="w-4 h-4 shrink-0"></i><span>{{ $label }}</span></span>
                    @if(!is_null($count))<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/5 text-zinc-400">{{ $count }}</span>@endif
                </button>
                @endforeach
                <a href="{{ url('/invite') }}" class="w-full px-4 py-3 rounded-xl flex items-center gap-3 text-xs sm:text-sm font-medium text-zinc-400 hover:text-white hover:bg-white/[0.04] transition-colors"><i data-lucide="gift" class="w-4 h-4 shrink-0"></i><span>Invite friends</span></a>
            </div>
        </div>

        <div class="min-w-0 w-full">
            <div x-show="activeNav === 'wallet'">
                <div class="flex items-center gap-8 mb-8 overflow-x-auto">
                    <button type="button" @click="activeTab = 'transactions'" class="relative pb-2.5 text-sm sm:text-base font-semibold transition-colors shrink-0" :class="activeTab === 'transactions' ? 'text-rose-500 font-bold' : 'text-zinc-400 hover:text-white'"><span>Transaction History</span><div x-show="activeTab === 'transactions'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-rose-600 rounded-full"></div></button>
                    <button type="button" @click="activeTab = 'episodes'" class="relative pb-2.5 text-sm sm:text-base font-semibold transition-colors shrink-0" :class="activeTab === 'episodes' ? 'text-rose-500 font-bold' : 'text-zinc-400 hover:text-white'"><span>Episodes Unlocked</span><div x-show="activeTab === 'episodes'" class="absolute bottom-0 left-0 right-0 h-0.5 bg-rose-600 rounded-full"></div></button>
                </div>
                <div x-show="activeTab === 'transactions'" x-cloak>
                    <div class="dr-content-card p-4 sm:p-6">
                        <div class="dr-tx-row text-xs sm:text-sm font-semibold text-zinc-400 pb-3"><div>Amount</div><div>Coins</div><div>Trading</div><div class="text-right">Trading Hours</div></div>
                        @forelse($transactions as $tx)
                        @php $color = ['paid'=>'text-emerald-400','pending'=>'text-amber-400','failed'=>'text-rose-400','canceled'=>'text-zinc-400'][$tx->status] ?? 'text-zinc-400'; @endphp
                        <div class="dr-tx-row text-xs sm:text-sm text-zinc-300 py-3 border-t border-white/5">
                            <div class="font-semibold text-white">{{ $tx->currency }} {{ number_format($tx->amount, 2) }}</div>
                            <div class="font-semibold {{ $tx->coins > 0 ? 'text-emerald-400' : 'text-zinc-500' }}">{{ $tx->coins > 0 ? '+' . num($tx->coins) : '+0' }}</div>
                            <div><div class="font-medium text-zinc-200">{{ $tx->package_name }}</div><div class="text-[11px] {{ $color }}">{{ ucfirst($tx->status) }}</div></div>
                            <div class="text-right text-zinc-400">{{ $tx->created_at->format('Y-m-d H:i') }}</div>
                        </div>
                        @empty
                        <div class="py-10 text-center text-sm text-zinc-500">No transactions yet.</div>
                        @endforelse
                    </div>
                </div>
                <div x-show="activeTab === 'episodes'" x-cloak>
                    <div class="dr-content-card p-4 sm:p-6">
                        <div class="dr-tx-row text-xs sm:text-sm font-semibold text-zinc-400 pb-3"><div>Drama / Episode</div><div>Coins Spent</div><div>Unlock Method</div><div class="text-right">Trading Hours</div></div>
                        @forelse($unlocks as $unlock)
                        <div class="dr-tx-row text-xs sm:text-sm text-zinc-300 py-3 border-t border-white/5">
                            <div><div class="font-semibold text-white">{{ $unlock->episode?->series?->title }}</div><div class="text-[11px] text-zinc-500">Episode {{ $unlock->episode?->number }}</div></div>
                            <div class="font-semibold text-rose-400">-{{ $unlock->coins_spent }}</div>
                            <div class="uppercase text-[11px] font-bold text-zinc-400">{{ $unlock->method }}</div>
                            <div class="text-right text-zinc-400">{{ $unlock->created_at->format('Y-m-d H:i') }}</div>
                        </div>
                        @empty
                        <div class="py-10 text-center text-sm text-zinc-500">No unlocked episodes yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div x-show="activeNav === 'mylist'" x-cloak class="space-y-4">
                <div class="flex items-center justify-between"><h2 class="text-base font-bold text-white uppercase Outfit">My List <span class="text-sm font-normal text-zinc-500">· {{ $favorites->count() }} items</span></h2><a href="{{ url('/my-list') }}" class="text-xs font-semibold text-rose-400">Open Full Page</a></div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($favorites as $series)
                    <div class="dr-content-card p-3 flex items-center gap-3">
                        <a href="{{ url('/watch/' . $series->slug) }}" class="shrink-0"><img src="{{ $series->poster_url }}" class="w-16 h-20 object-cover rounded-lg" alt="{{ $series->title }}"></a>
                        <div class="min-w-0 flex-1"><a href="{{ url('/watch/' . $series->slug) }}" class="block text-sm font-bold text-white truncate">{{ $series->title }}</a><div class="text-[11px] text-zinc-500 mt-0.5">{{ $series->episodes()->count() }} Episodes</div><a href="{{ url('/watch/' . $series->slug) }}" class="inline-block mt-2 text-[11px] font-bold text-rose-400">Watch Now</a></div>
                        <form method="POST" action="{{ url('/series/' . $series->id . '/favorite') }}">@csrf<button class="px-3 py-1.5 rounded-lg bg-zinc-900 border border-zinc-800 text-[11px] font-bold text-zinc-300">Remove</button></form>
                    </div>
                    @empty
                    <div class="dr-content-card p-8 text-center text-sm text-zinc-500">Your watchlist is empty.</div>
                    @endforelse
                </div>
            </div>

            <div x-show="activeNav === 'history'" x-cloak class="space-y-4">
                <div class="flex items-center justify-between"><h2 class="text-base font-bold text-white uppercase Outfit">Watch history <span class="text-sm font-normal text-zinc-500">· {{ $histories->count() }} items</span></h2><a href="{{ url('/history') }}" class="text-xs font-semibold text-rose-400">Open Full Page</a></div>
                <div class="space-y-2.5">
                    @forelse($histories as $h)
                    @php $series = $h->series; $pct = $h->duration_ms > 0 ? min(100, round($h->progress_ms / $h->duration_ms * 100)) : 0; $done = $pct >= 95; @endphp
                    @if($series)
                    <div class="dr-content-card p-4 flex items-center gap-4">
                        <img src="{{ $series->poster_url }}" class="w-12 h-16 object-cover rounded-lg shrink-0" alt="{{ $series->title }}">
                        <div class="min-w-0 flex-1"><div class="text-sm font-bold text-white truncate">{{ $series->title }}</div><div class="text-[11px] text-zinc-500 mt-0.5">Episode {{ $h->episode?->number }} • {{ $h->watched_at?->diffForHumans() }} · {{ $done ? 'Completed' : 'Watched' }}</div><div class="mt-2 h-1.5 rounded-full bg-white/10 overflow-hidden"><div class="h-full rounded-full" style="width: {{ $pct }}%; background: var(--accent-primary);"></div></div></div>
                        <div class="text-end shrink-0"><div class="text-sm font-black" style="color: var(--accent-primary);">{{ $pct }}%</div><a href="{{ url('/watch/' . $series->slug . '?episode=' . ($h->episode?->number ?? 1)) }}" class="mt-1 inline-block text-[11px] font-bold text-zinc-300 hover:text-white">{{ $done ? 'Rewatch' : 'Resume' }}</a></div>
                    </div>
                    @endif
                    @empty
                    <div class="dr-content-card p-8 text-center text-sm text-zinc-500">No watch history yet.</div>
                    @endforelse
                </div>
            </div>

            <div x-show="activeNav === 'profile'" x-cloak class="dr-content-card p-5 sm:p-7 space-y-6">
                <h2 class="text-base sm:text-lg font-bold text-white Outfit">Profile Settings</h2>
                <form method="POST" action="{{ url('/my-account/update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="flex items-center gap-4"><img src="{{ $user->avatar_url }}" class="w-16 h-16 rounded-full object-cover border border-white/10" alt=""><div><label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-zinc-900 border border-zinc-800 text-xs font-bold text-zinc-200 cursor-pointer"><i data-lucide="upload" class="w-4 h-4"></i>Upload New Avatar<input type="file" name="avatar" accept="image/*" class="hidden"></label><p class="text-[11px] text-zinc-500 mt-1">JPG, PNG, or WEBP up to 2MB.</p></div></div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">Full Name *</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div>
                        <div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">Email Address *</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div>
                    </div>
                    <div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">Phone Number</label><input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div>
                    <button type="submit" class="px-6 py-3 rounded-xl text-sm font-bold text-white" style="background: var(--accent-primary);">Save Profile</button>
                </form>
            </div>

            <div x-show="activeNav === 'security'" x-cloak class="space-y-5">
                <div class="dr-content-card p-5 sm:p-7 space-y-4">
                    <h2 class="text-base sm:text-lg font-bold text-white Outfit">Update Password</h2>
                    <form method="POST" action="{{ url('/my-account/password') }}" class="space-y-4">
                        @csrf
                        <div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">Current Password *</label><input type="password" name="current_password" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div>
                        <div class="grid sm:grid-cols-2 gap-4"><div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">New Password *</label><input type="password" name="password" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div><div><label class="block text-[10px] font-bold text-zinc-400 uppercase tracking-wider mb-1.5">Confirm New Password *</label><input type="password" name="password_confirmation" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white focus:outline-none focus:border-rose-500"></div></div>
                        <button type="submit" class="px-6 py-3 rounded-xl text-sm font-bold text-white" style="background: var(--accent-primary);">Change Password</button>
                    </form>
                </div>
                <div class="dr-content-card p-5 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between gap-3"><div><h2 class="text-base font-bold text-white Outfit">Two-factor authentication</h2><p class="text-xs text-zinc-500 mt-1">Add an extra layer of security to your account using an authenticator app.</p></div><span class="rounded-full px-3 py-1 text-xs font-bold {{ $twoFaEnabled ? 'bg-emerald-500/15 text-emerald-400' : 'bg-zinc-800 text-zinc-400' }}">{{ $twoFaEnabled ? 'Enabled' : 'Disabled' }}</span></div>
                    @if($twoFaEnabled)
                        <p class="text-sm text-zinc-300">Two-factor authentication is active on your account.</p>
                        <form method="POST" action="{{ url('/my-account/2fa/disable') }}">@csrf<button class="px-5 py-2.5 rounded-xl bg-zinc-900 border border-zinc-800 text-xs font-bold text-rose-400">Disable 2FA</button></form>
                    @else
                        <div class="grid sm:grid-cols-[200px_1fr] gap-5 items-start">
                            <div id="qrcode" class="w-[180px] h-[180px] bg-white rounded-xl p-2 flex items-center justify-center"></div>
                            <div class="space-y-3"><p class="text-sm text-zinc-300">Scan this QR code with Google Authenticator or 1Password:</p><p class="text-xs text-zinc-400">Or enter this key manually:</p><code class="block break-all rounded-xl bg-zinc-900 border border-zinc-800 px-3 py-2 text-xs font-mono text-amber-300">{{ $secret }}</code>
                                <form method="POST" action="{{ url('/my-account/2fa/confirm') }}" class="space-y-2">@csrf<label class="block text-xs text-zinc-300">Enter the 6-digit verification code:</label><input type="text" name="code" maxlength="6" required class="w-full px-4 py-3 bg-zinc-900 border border-zinc-800 rounded-xl text-sm text-white tracking-widest"><button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white" style="background: var(--accent-primary);">Verify &amp; Enable</button></form>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
    (function(){
        const el = document.getElementById('qrcode');
        if (el && typeof QRCode !== 'undefined') { el.innerHTML = ''; new QRCode(el, { text: @json($otpauth), width: 164, height: 164, colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M }); }
    })();
</script>
@endsection
