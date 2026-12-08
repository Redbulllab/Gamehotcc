@props(['games', 'title' => null, 'icon' => null, 'category' => null, 'moreUrl' => null, 'eager' => 0, 'featured' => false])

{{-- Lưới ô game vuông. featured: ô đầu tiên chiếm 2×2 --}}
@if ($games->isNotEmpty())
    <section {{ $attributes->class('mt-8 first:mt-0') }}>
        @if ($title)
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="flex min-w-0 items-center gap-2 text-lg font-bold tracking-tight sm:text-xl">
                    @if ($category)<span aria-hidden="true"><x-category-icon :category="$category" /></span>@elseif ($icon)<span aria-hidden="true">{{ $icon }}</span>@endif
                    <span class="truncate">{{ $title }}</span>
                </h2>
                @if ($moreUrl)
                    <a href="{{ $moreUrl }}" class="shrink-0 text-sm font-semibold text-brand-400 hover:underline">{{ __('Xem tất cả') }} →</a>
                @endif
            </div>
        @endif
        <div class="grid grid-flow-dense grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6">
            @foreach ($games as $i => $game)
                <x-game-card :game="$game" :eager="$i < $eager" :featured="$featured && $i === 0" />
            @endforeach
        </div>
    </section>
@endif
