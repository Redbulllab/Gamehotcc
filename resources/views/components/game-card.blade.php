@props(['game', 'eager' => false, 'featured' => false])

{{-- Ô game: ảnh vuông, tên hiện trên ảnh (máy tính: hiện khi rê chuột, ô nổi bật luôn hiện) --}}
<a href="{{ $game->url() }}" {{ $attributes->class([
    'group relative block overflow-hidden rounded-xl bg-ink-800 ring-1 ring-white/5 transition hover:ring-2 hover:ring-brand-400',
    'col-span-2 row-span-2' => $featured,
]) }}>
    <x-game-thumb :game="$game" :eager="$eager" square />
    <span @class([
        'pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 to-transparent px-2.5 pt-8 pb-2 text-[#fff] transition',
        'sm:p-4' => $featured,
        'lg:translate-y-1 lg:opacity-0 lg:group-hover:translate-y-0 lg:group-hover:opacity-100' => ! $featured,
    ])>
        <h3 @class(['line-clamp-2 leading-tight font-semibold drop-shadow', 'text-lg sm:text-2xl sm:font-extrabold' => $featured, 'text-sm' => ! $featured])>{{ $game->name }}</h3>
    </span>
</a>
