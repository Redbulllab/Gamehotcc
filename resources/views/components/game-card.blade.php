@props(['game', 'eager' => false, 'large' => false])

@php
    // Danh mục chính (đã eager-load categories ở hầu hết danh sách; không có thì bỏ qua để tránh thêm truy vấn)
    $cat = $game->relationLoaded('categories') ? $game->primaryCategory() : null;
@endphp

<a href="{{ $game->url() }}" {{ $attributes->class('group block overflow-hidden rounded-2xl bg-ink-800 shadow-sm ring-1 ring-white/5 transition duration-200 hover:-translate-y-1 hover:shadow-xl hover:shadow-brand-500/10 hover:ring-brand-500/60') }}>
    <x-game-thumb :game="$game" :eager="$eager" />
    <div class="px-3 pt-2 pb-2.5">
        <h3 class="line-clamp-1 text-sm font-bold {{ $large ? 'sm:text-base' : '' }}">{{ $game->name }}</h3>
        <div class="mt-0.5 flex items-center justify-between gap-2 text-xs text-slate-500">
            <span class="truncate">{{ $cat ? $cat->icon.' '.$cat->name : '' }}</span>
            <span class="flex shrink-0 items-center gap-1.5">
                @if ($game->rating_count)
                    <span class="font-semibold text-amber-500" title="{{ __(':n lượt đánh giá', ['n' => $game->rating_count]) }}">★ {{ number_format($game->averageRating(), 1) }}</span>
                @endif
                @if ($game->is_mobile_friendly)
                    <span title="{{ __('Chơi được trên điện thoại') }}" aria-label="{{ __('Chơi được trên điện thoại') }}">📱</span>
                @endif
            </span>
        </div>
    </div>
</a>
