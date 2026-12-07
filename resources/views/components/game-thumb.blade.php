@props(['game', 'eager' => false, 'square' => false])

@php
    $thumb = $game->thumbnailUrl();
    $preview = $game->exists ? $game->previewVideoUrl() : null;
    $hue = ($game->id * 47) % 360;
    $initials = collect(preg_split('/\s+/u', $game->name))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div {{ $attributes->class(['relative overflow-hidden bg-ink-700', $square ? 'aspect-square' : 'aspect-[4/3]']) }}>
    @if ($thumb)
        <img src="{{ $thumb }}" alt="{{ $game->name }}" width="400" height="{{ $square ? 400 : 300 }}"
             loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" @if ($eager) fetchpriority="high" @endif
             class="size-full object-cover transition duration-300 group-hover:scale-105">
    @else
        {{-- Ảnh tạm khi game chưa có thumbnail --}}
        <div class="grid size-full place-items-center transition duration-300 group-hover:scale-105"
             style="background: linear-gradient(135deg, hsl({{ $hue }} 70% 45%), hsl({{ ($hue + 60) % 360 }} 70% 30%))">
            <span class="text-4xl font-extrabold tracking-tight text-[#fff]/90 drop-shadow">{{ $initials }}</span>
        </div>
    @endif
    @if ($preview)
        {{-- Video xem trước: chỉ tải & phát khi rê chuột vào thẻ game (resources/js/preview-video.js) --}}
        <video data-preview-src="{{ $preview }}" muted loop playsinline preload="none" disablepictureinpicture aria-hidden="true"
               class="pointer-events-none absolute inset-0 size-full object-cover opacity-0 transition-opacity duration-300"></video>
    @endif
</div>
