@extends('layouts.public')
@section('title', setting('app_name', 'DrameReel') . ' - Premium Short Drama Streaming')

@section('content')
@php $heroCount = max(1, $heroSeries->count()); @endphp
<div x-data="{ currentHeroIndex: 0, heroCount: {{ $heroCount }}, timer: null, startAutoSlide() { if (this.heroCount > 1) { this.stopAutoSlide(); this.timer = setInterval(() => { this.currentHeroIndex = (this.currentHeroIndex + 1) % this.heroCount; }, 5000); } }, stopAutoSlide() { if (this.timer) { clearInterval(this.timer); this.timer = null; } } }"
     x-init="startAutoSlide(); $watch('currentHeroIndex', () => $nextTick(() => { if (window.lucide) window.lucide.createIcons(); }))"
     @mouseenter="stopAutoSlide()" @mouseleave="startAutoSlide()" class="space-y-4 sm:space-y-8">
    <section data-hero-overlay class="rs-hero relative w-full overflow-hidden bg-black -mt-16 sm:-mt-20 lg:-mt-24" style="height: clamp(540px, 38vw, 1100px);">
        @foreach($heroSeries as $i => $series)
        <div x-show="currentHeroIndex === {{ $i }}" @if($i > 0) x-cloak style="display: none;" @endif x-transition:enter="transition ease-out duration-700" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-500 absolute inset-0" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute inset-0">
            <img src="{{ $series->featured_image_url }}" alt="{{ $series->title }}" class="rs-hero-img absolute inset-0 h-full w-full object-cover object-center" @if($i > 0) loading="lazy" @endif>
            <div class="absolute inset-0 bg-gradient-to-r rtl:bg-gradient-to-l from-black/90 via-black/45 via-45% to-transparent"></div>
            <div class="absolute inset-x-0 bottom-0 h-2/5 bg-gradient-to-t from-[#030303] via-[#030303]/70 to-transparent"></div>
            <div class="absolute inset-x-0 top-0 h-36 bg-gradient-to-b from-black/70 to-transparent"></div>
            <div class="site-container relative flex h-full flex-col justify-end pb-14 sm:pb-16 lg:pb-[4.5vw]">
                <div class="max-w-[640px] lg:max-w-[min(44vw,900px)]">
                    <h1 class="text-3xl sm:text-5xl lg:text-[clamp(40px,2.6vw,64px)] font-bold leading-[1.15] tracking-tight text-white drop-shadow-xl line-clamp-2">{{ $series->title }}</h1>
                    <div class="mt-4 lg:mt-5 flex flex-wrap items-center gap-2 lg:gap-2.5">
                        <span class="rounded-full px-3 lg:px-3.5 py-1 lg:py-1.5 text-sm lg:text-[clamp(15px,.9vw,20px)] font-semibold text-white" style="background: var(--accent-primary);">Hot</span>
                        @foreach($series->categories->take(2) as $cat)
                        <span class="max-w-[220px] truncate rounded-full bg-white/15 px-3 lg:px-3.5 py-1 lg:py-1.5 text-sm lg:text-[clamp(15px,.9vw,20px)] text-zinc-100 backdrop-blur">{{ $cat->name }}</span>
                        @endforeach
                        @if($series->free_episodes > 0)
                        <span class="rounded-full bg-white/15 px-3 lg:px-3.5 py-1 lg:py-1.5 text-sm lg:text-[clamp(15px,.9vw,20px)] text-zinc-100 backdrop-blur">{{ $series->free_episodes }} free episodes</span>
                        @endif
                    </div>
                    <p class="mt-4 lg:mt-5 max-w-[560px] lg:max-w-[min(36vw,760px)] text-sm sm:text-base lg:text-[clamp(16px,.95vw,21px)] leading-relaxed text-zinc-300 line-clamp-2">{{ $series->synopsis }}</p>
                    <div class="mt-7 lg:mt-9 flex items-center gap-3 lg:gap-4">
                        <a href="{{ url('/watch/' . $series->slug) }}" class="inline-flex h-14 lg:h-[clamp(60px,3.4vw,80px)] w-52 sm:w-64 lg:w-[clamp(260px,13.5vw,340px)] items-center justify-center gap-3 rounded-full bg-white text-lg lg:text-[clamp(22px,1.25vw,28px)] font-bold text-zinc-950 shadow-2xl transition hover:bg-zinc-200 active:scale-[.98]">
                            <svg class="h-5 w-5 lg:h-7 lg:w-7 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>Play
                        </a>
                        <button type="button" onclick="toggleFavoriteHome({{ $series->id }}, this)" title="Add to Watchlist" class="inline-flex h-14 w-14 lg:h-[clamp(60px,3.4vw,80px)] lg:w-[clamp(60px,3.4vw,80px)] items-center justify-center rounded-full border {{ in_array($series->id, $favoriteIds ?? []) ? 'bg-amber-500 border-amber-600 text-zinc-950' : 'border-white/25 bg-white/10 text-white' }} backdrop-blur transition hover:bg-white/20">
                            <i data-lucide="{{ in_array($series->id, $favoriteIds ?? []) ? 'check' : 'plus' }}" class="h-6 w-6"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        <div class="site-container pointer-events-none absolute inset-x-0 bottom-14 sm:bottom-16 lg:bottom-[4.5vw] z-10 hidden lg:flex justify-end">
            <div class="pointer-events-auto flex items-center gap-3">
                @foreach($heroSeries as $i => $series)
                <button type="button" @click="currentHeroIndex = {{ $i }}; startAutoSlide()" aria-label="{{ $series->title }}" class="relative aspect-[3/4] w-[clamp(84px,5vw,130px)] overflow-hidden rounded-lg transition-all duration-300" :class="currentHeroIndex === {{ $i }} ? 'ring-2 ring-white scale-105 opacity-100' : 'opacity-60 hover:opacity-100'">
                    <img src="{{ $series->poster_url }}" alt="" loading="lazy" class="h-full w-full object-cover">
                </button>
                @endforeach
                <button type="button" @click="currentHeroIndex = (currentHeroIndex + 1) % heroCount; startAutoSlide()" aria-label="Next" class="ms-1 inline-flex h-10 w-10 items-center justify-center text-white/80 hover:text-white"><i data-lucide="chevron-right" class="h-7 w-7 rtl:rotate-180"></i></button>
            </div>
        </div>
        <div class="absolute inset-x-0 bottom-5 z-10 flex justify-center gap-1.5 lg:hidden">
            @foreach($heroSeries as $i => $series)
            <button type="button" @click="currentHeroIndex = {{ $i }}; startAutoSlide()" aria-label="{{ $i + 1 }}" class="h-1.5 rounded-full transition-all" :class="currentHeroIndex === {{ $i }} ? 'w-6 bg-white' : 'w-1.5 bg-white/40'"></button>
            @endforeach
        </div>
    </section>

    <div class="site-container space-y-10 sm:space-y-12 lg:space-y-16 pb-16">
        @include('public.partials.series-row', ['title' => 'New Release', 'seriesList' => $newReleases, 'viewAll' => url('/dramas')])
        @include('public.partials.series-row', ['title' => 'Top 10', 'icon' => 'flame', 'seriesList' => $topTen, 'ranked' => true])
        <div id="explore" class="space-y-10 sm:space-y-12 lg:space-y-16 pt-2">
            @foreach($categoryRows as $row)
                @if($row['series']->isNotEmpty())
                @include('public.partials.series-row', ['title' => $row['category']->name, 'seriesList' => $row['series'], 'viewAll' => url('/category/' . $row['category']->slug)])
                @endif
            @endforeach
        </div>
    </div>

    @if($dailyPick)
    <div x-data="dailyRecommendationModalComponent()" x-show="showDailyModal" x-cloak @keydown.escape.window="closeDailyModal()" class="fixed inset-0 z-[99999] flex flex-col items-center justify-center p-4 overflow-y-auto" style="display: none; position: fixed; inset: 0; z-index: 99999; background-color: rgba(0, 0, 0, 0.85); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
        <div class="fixed inset-0 -z-10" style="position: fixed; inset: 0; z-index: -1;" @click="closeDailyModal()"></div>
        <div class="relative rounded-3xl overflow-hidden bg-zinc-950 flex flex-col group transition-all" style="width: 100%; max-width: 370px; border-radius: 28px; box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.95), 0 0 0 1px rgba(255, 255, 255, 0.12);">
            <div class="relative w-full overflow-hidden bg-black" style="height: 520px; width: 100%;">
                <img src="{{ $dailyPick->poster_url }}" alt="{{ $dailyPick->title }}" class="w-full h-full object-cover object-top transition-transform duration-700 group-hover:scale-105" style="width: 100%; height: 100%; object-fit: cover; object-position: top center;">
                <div class="absolute inset-x-0 top-0 h-28 pointer-events-none" style="background: linear-gradient(to bottom, rgba(0,0,0,0.7) 0%, transparent 100%);"></div>
                <div class="absolute inset-0 flex flex-col justify-end p-5 sm:p-6 text-center" style="background: linear-gradient(to top, #000000 0%, rgba(0, 0, 0, 0.95) 30%, rgba(0, 0, 0, 0.7) 50%, rgba(0, 0, 0, 0.2) 70%, transparent 100%);">
                    <div style="margin-bottom: 8px;" class="flex items-center justify-center"><h3 class="text-2xl font-black text-white leading-tight line-clamp-2" style="text-shadow: 0 2px 10px rgba(0,0,0,0.9);">{{ $dailyPick->title }}</h3></div>
                    <p class="text-xs text-zinc-300 font-medium line-clamp-1" style="font-size: 13px; color: #e4e4e7; margin-bottom: 20px; text-shadow: 0 2px 8px rgba(0,0,0,0.9);">{{ $dailyPick->categories->take(3)->pluck('name')->implode(' • ') }}</p>
                    <div style="display: flex; gap: 12px; width: 100%;">
                        <a href="{{ url('/watch/' . $dailyPick->slug) }}" @click="closeDailyModal()" class="flex-1 active:scale-95 transition-all duration-150" style="flex: 1; height: 46px; border-radius: 9999px; background-color: #ffffff; color: #000000; font-weight: 700; font-size: 14px; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 15px rgba(255,255,255,0.2);"><i data-lucide="play" class="w-4 h-4 fill-black text-black"></i><span>Watch</span></a>
                        <button type="button" @click="toggleDailyFavorite('{{ url('/series/' . $dailyPick->id . '/favorite') }}', '{{ url('/login') }}')" class="flex-1 active:scale-95 transition-all duration-150 cursor-pointer" style="flex: 1; height: 46px; border-radius: 9999px; background-color: rgba(255, 255, 255, 0.15); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.25); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <i data-lucide="star" class="w-4 h-4 transition-colors duration-150" :class="isFavorited ? 'text-amber-400 fill-amber-400' : 'text-white'"></i>
                            <span x-show="!isFavorited">Favorites</span><span x-show="isFavorited" x-cloak>Saved</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <button type="button" @click="closeDailyModal()" aria-label="Close recommendation" class="rounded-full bg-zinc-900/90 hover:bg-zinc-800 hover:scale-110 active:scale-95 text-white flex items-center justify-center backdrop-blur-md transition-all duration-200 shadow-2xl cursor-pointer" style="width: 44px; height: 44px; min-width: 44px; min-height: 44px; border-radius: 9999px; margin-top: 16px; border: 1px solid rgba(255, 255, 255, 0.25);"><i data-lucide="x" class="w-5 h-5 text-white"></i></button>
    </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
    window.toggleFavoriteHome = function(seriesId, btn) {
        if (!{{ auth()->check() ? 'true' : 'false' }}) {
            openAuthModal("Please sign in to add this drama to your watchlist.");
            return;
        }
        fetch('/series/' + seriesId + '/favorite', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }
        }).then(res => res.json()).then(data => {
            if (data.status === 'success') {
                const icon = btn.querySelector('i');
                if (data.favorited) {
                    btn.classList.remove('bg-white/10', 'hover:bg-white/20', 'border-white/25', 'text-white');
                    btn.classList.add('bg-amber-500', 'hover:bg-amber-600', 'border-amber-600', 'text-zinc-950');
                    if (icon) icon.setAttribute('data-lucide', 'check');
                } else {
                    btn.classList.remove('bg-amber-500', 'hover:bg-amber-600', 'border-amber-600', 'text-zinc-950');
                    btn.classList.add('bg-white/10', 'hover:bg-white/20', 'border-white/25', 'text-white');
                    if (icon) icon.setAttribute('data-lucide', 'plus');
                }
                if (window.lucide) window.lucide.createIcons();
                if (window.showToast) window.showToast(data.favorited ? 'Added to My List' : 'Removed from My List');
            } else {
                showAlert(data.message || 'Unable to update watchlist.');
            }
        }).catch(() => showAlert('Unable to update watchlist.'));
    };

    function dailyRecommendationModalComponent() {
        return {
            showDailyModal: false,
            isFavorited: {{ $dailyPick && in_array($dailyPick->id, $favoriteIds ?? []) ? 'true' : 'false' }},
            favLoading: false,
            init() {
                const today = new Date().toISOString().slice(0, 10);
                const lastSeenDate = localStorage.getItem('dramereel_daily_recommendation_date');
                if (lastSeenDate !== today) {
                    setTimeout(() => { this.showDailyModal = true; this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); }); }, 800);
                }
            },
            closeDailyModal() {
                this.showDailyModal = false;
                localStorage.setItem('dramereel_daily_recommendation_date', new Date().toISOString().slice(0, 10));
            },
            async toggleDailyFavorite(favoriteUrl, loginUrl) {
                if (this.favLoading) return;
                this.favLoading = true;
                try {
                    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                    const res = await fetch(favoriteUrl, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenMeta ? tokenMeta.content : '' } });
                    if (res.status === 401) { window.location.href = loginUrl; return; }
                    const data = await res.json();
                    if (data.status === 'success') { this.isFavorited = !!data.favorited; this.$nextTick(() => { if (window.lucide) window.lucide.createIcons(); }); }
                } catch (e) { console.error(e); }
                finally { this.favLoading = false; }
            }
        };
    }
</script>
@endsection
