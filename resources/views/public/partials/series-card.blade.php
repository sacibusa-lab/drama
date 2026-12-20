@php
    $rank = $rank ?? null;
    $img = $series->poster_url;
    $watchUrl = url('/watch/' . $series->slug);
    $genreLine = $series->categories->take(3)->pluck('name')->implode('  |  ');
    $views = compact_num($series->views);
    $isFav = isset($favoriteIds) && in_array($series->id, $favoriteIds, true);
@endphp
<div class="rs-card group/card relative" @if($rank) data-rank="{{ $rank }}" @endif>
    <a href="{{ $watchUrl }}" class="block">
        <div class="relative aspect-[3/4] overflow-hidden rounded-xl bg-zinc-900 ring-1 ring-white/5">
            <img src="{{ $img }}" alt="{{ $series->title }}" loading="lazy" class="h-full w-full object-cover">
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-black/80 to-transparent"></div>
            @if($series->is_featured)
            <span class="absolute top-2 start-2 rounded-md px-2 py-0.5 text-[11px] lg:text-[13px] font-bold text-white shadow" style="background: var(--accent-primary);">Hot</span>
            @endif
            @if($series->is_premium)
            <span class="absolute top-2 end-2 rounded-md bg-amber-400 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-zinc-950">VIP</span>
            @endif
            <span class="absolute bottom-2 end-2 inline-flex items-center gap-1 text-[12px] font-semibold text-white drop-shadow">
                <svg class="h-3 w-3 fill-white" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>{{ $views }}
            </span>
            @if($rank)
            <span class="rs-rank {{ $rank <= 3 ? 'rs-rank--gold' : '' }}" aria-hidden="true">{{ $rank }}</span>
            @endif
        </div>
        <h3 class="mt-2.5 lg:mt-3 line-clamp-2 text-[15px] lg:text-[clamp(16px,.95vw,20px)] font-medium leading-snug text-zinc-100">{{ $series->title }}</h3>
        <p class="mt-1 line-clamp-1 text-[13px] lg:text-[clamp(13px,.75vw,16px)] text-zinc-500">{{ $genreLine }}</p>
    </a>

    <div class="rs-pop pointer-events-none absolute -inset-x-3 -top-3 z-30 hidden rounded-2xl p-2 opacity-0 lg:block" style="background: linear-gradient(180deg, rgba(42,42,50,.97) 0%, rgba(24,24,29,.98) 100%); box-shadow: 0 24px 60px -12px rgba(0,0,0,.85), 0 0 0 1px rgba(255,255,255,.07);">
        <a href="{{ $watchUrl }}" class="block">
            <div class="relative aspect-[3/4] overflow-hidden rounded-xl">
                <img src="{{ $img }}" alt="" loading="lazy" class="h-full w-full object-cover">
                <span class="absolute bottom-2 end-2 inline-flex items-center gap-1 text-[12px] font-semibold text-white drop-shadow"><svg class="h-3 w-3 fill-white" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>{{ $views }}</span>
            </div>
        </a>
        <div class="px-2 pb-2 pt-3">
            <a href="{{ $watchUrl }}" class="line-clamp-1 text-[15px] font-semibold text-white">{{ $series->title }}</a>
            <p class="mt-1 line-clamp-1 text-[12px] text-zinc-400">{{ $genreLine }}</p>
            <p class="mt-1.5 line-clamp-2 text-[12px] leading-relaxed text-zinc-400">{{ $series->synopsis }}</p>
            <div class="mt-3 flex items-center gap-2">
                <a href="{{ $watchUrl }}" class="inline-flex h-10 flex-1 items-center justify-center gap-2 rounded-full bg-white text-sm font-bold text-zinc-950 hover:bg-zinc-200"><svg class="h-3.5 w-3.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>Play</a>
                <button type="button" onclick="toggleFavoriteHome({{ $series->id }}, this)" title="Add to Watchlist" class="inline-flex h-10 w-10 items-center justify-center rounded-full {{ $isFav ? 'bg-amber-500 text-zinc-950' : 'bg-white/10 text-white hover:bg-white/20' }}"><i data-lucide="{{ $isFav ? 'bookmark-check' : 'bookmark' }}" class="h-4 w-4"></i></button>
                <button type="button" title="Share" onclick="(navigator.share ? navigator.share({ title: @js($series->title), url: @js($watchUrl) }) : navigator.clipboard.writeText(@js($watchUrl)).then(() => window.showToast && showToast('Link copied!'))).catch(() => {})" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20"><i data-lucide="share-2" class="h-4 w-4"></i></button>
            </div>
        </div>
    </div>
</div>
