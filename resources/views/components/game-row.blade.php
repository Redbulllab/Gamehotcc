@props(['games', 'title', 'icon' => null, 'moreUrl' => null, 'count' => null, 'eager' => 0])

{{--
    Hàng game cuộn ngang (kiểu cổng game): vuốt trên điện thoại, nút ‹ › trên máy tính.
    Thẻ game dùng lại <x-game-card> (có video xem trước khi rê chuột).
--}}
@if ($games->isNotEmpty())
    <section x-data="{ el: null, atStart: true, atEnd: false,
                       sync() { this.atStart = this.el.scrollLeft < 8; this.atEnd = this.el.scrollLeft + this.el.clientWidth > this.el.scrollWidth - 8 },
                       go(d) { this.el.scrollBy({ left: d * this.el.clientWidth * 0.9, behavior: 'smooth' }) } }"
             x-init="el = $refs.track; sync()"
             {{ $attributes->class('mt-10') }}>
        <div class="mb-3 flex items-center gap-3">
            <h2 class="flex min-w-0 items-center gap-2 text-lg leading-tight font-extrabold tracking-tight sm:text-2xl">
                @if ($icon)<span class="grid size-9 shrink-0 place-items-center rounded-xl bg-ink-700 text-lg" aria-hidden="true">{{ $icon }}</span>@endif
                <span class="line-clamp-2">{{ $title }}</span>
                @if ($count)<span class="hidden shrink-0 rounded-full bg-ink-700 px-2 py-0.5 text-xs font-semibold text-slate-400 sm:inline">{{ $count }}</span>@endif
            </h2>
            <div class="ml-auto flex shrink-0 items-center gap-2">
                @if ($moreUrl)
                    <a href="{{ $moreUrl }}" class="rounded-full bg-ink-700 px-3 py-1.5 text-sm font-semibold text-brand-400 transition hover:bg-brand-500 hover:text-[#fff]">{{ __('Xem tất cả') }} →</a>
                @endif
                <button type="button" x-on:click="go(-1)" :disabled="atStart" class="hidden size-9 place-items-center rounded-full bg-ink-800 shadow ring-1 ring-white/10 transition hover:bg-ink-700 disabled:opacity-30 sm:grid" aria-label="{{ __('Trước') }}">‹</button>
                <button type="button" x-on:click="go(1)" :disabled="atEnd" class="hidden size-9 place-items-center rounded-full bg-ink-800 shadow ring-1 ring-white/10 transition hover:bg-ink-700 disabled:opacity-30 sm:grid" aria-label="{{ __('Sau') }}">›</button>
            </div>
        </div>
        <div x-ref="track" x-on:scroll.debounce.50ms="sync()"
             class="-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-3 overflow-x-auto px-4 pt-1 pb-3 [scrollbar-width:none] sm:gap-4 [&::-webkit-scrollbar]:hidden">
            @foreach ($games as $i => $game)
                <x-game-card :game="$game" :eager="$i < $eager"
                             class="w-[44%] shrink-0 snap-start sm:w-[30%] md:w-[23%] lg:w-[calc((100%-5*1rem)/6)]" />
            @endforeach
        </div>
    </section>
@endif
