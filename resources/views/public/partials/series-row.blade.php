<section class="rs-row" x-data="{ el: null, atStart: true, atEnd: false, upd() { const e = this.el; if (!e) return; const s = Math.abs(e.scrollLeft); this.atStart = s < 8; this.atEnd = s + e.clientWidth >= e.scrollWidth - 8; }, go(d) { const e = this.el; const dir = getComputedStyle(e).direction === 'rtl' ? -1 : 1; e.scrollBy({ left: d * dir * e.clientWidth * 0.9, behavior: 'smooth' }); } }" x-init="el = $refs.track; $nextTick(() => upd())">
    <div class="mb-4 lg:mb-6 flex items-end justify-between gap-4">
        <h2 class="flex items-center gap-2 text-xl sm:text-[26px] lg:text-[clamp(26px,1.6vw,38px)] font-bold tracking-tight text-white">
            @if(!empty($icon))<i data-lucide="{{ $icon }}" class="h-5 w-5 sm:h-6 sm:w-6" style="color: var(--accent-primary);"></i>@endif
            {{ $title }}
        </h2>
        @if(!empty($viewAll))
        <a href="{{ $viewAll }}" class="inline-flex shrink-0 items-center gap-0.5 text-sm lg:text-base text-zinc-400 hover:text-white">View All <i data-lucide="chevron-right" class="h-4 w-4 rtl:rotate-180"></i></a>
        @endif
    </div>
    <div class="rs-bleed relative group/row">
        <div x-ref="track" @scroll.passive="upd()" class="rs-track flex gap-4 sm:gap-5 lg:gap-6 overflow-x-auto overscroll-x-contain scroll-smooth snap-x snap-mandatory pb-2 {{ !empty($ranked) ? 'rs-track--ranked' : '' }}">
            @foreach($seriesList as $series)
            <div class="rs-slot snap-start shrink-0">
                @include('public.partials.series-card', ['series' => $series, 'rank' => !empty($ranked) ? $loop->iteration : null])
            </div>
            @endforeach
        </div>
        <button type="button" x-show="!atStart" x-cloak @click="go(-1)" aria-label="Previous" class="rs-arrow start-0 -translate-x-1/2 rtl:translate-x-1/2"><i data-lucide="chevron-left" class="h-6 w-6 rtl:rotate-180"></i></button>
        <button type="button" x-show="!atEnd" @click="go(1)" aria-label="Next" class="rs-arrow rs-arrow--end end-0 translate-x-1/2 rtl:-translate-x-1/2"><i data-lucide="chevron-right" class="h-6 w-6 rtl:rotate-180"></i></button>
    </div>
</section>
