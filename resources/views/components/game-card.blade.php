@props(['game', 'eager' => false, 'featured' => false])

{{-- Ô game: ảnh vuông, tên hiện trên ảnh (máy tính: hiện khi rê chuột, ô nổi bật luôn hiện) --}}
<a href="{{ $game->url() }}" {{ $attributes->class([
    'group relative block overflow-hidden rounded-xl bg-ink-800 ring-1 ring-white/5 transition hover:ring-2 hover:ring-white/40',
    'col-span-2 row-span-2' => $featured,
]) }}>
    <x-game-thumb :game="$game" :eager="$eager" square />
    <span class="pointer-events-none absolute inset-x-0 bottom-0 translate-y-1 bg-gradient-to-t from-black/85 to-transparent px-3 pt-7 pb-2 text-white opacity-0 transition group-hover:translate-y-0 group-hover:opacity-100 group-focus-visible:translate-y-0 group-focus-visible:opacity-100">
        <h3 class="line-clamp-2 text-sm leading-tight font-semibold">{{ $game->name }}</h3>
    </span>
</a>
