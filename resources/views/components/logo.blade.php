@props(['size' => 'md'])

@php
    // Chữ thương hiệu 3 màu "Game|World|Hot" (đổi APP_NAME khác thì hiện nguyên tên, 1 màu)
    $name = config('app.name');
    $parts = preg_match('/^(Game)(World)(Hot)$/i', $name, $m) ? array_slice($m, 1) : null;
    [$img, $text] = match ($size) {
        'sm' => ['size-7', 'text-lg'],
        'lg' => ['size-14', 'text-4xl'],
        default => ['size-11', 'text-[1.65rem]'],
    };
@endphp

<span {{ $attributes->class('inline-flex items-center gap-1.5') }}>
    <img src="{{ ($logo = \App\Support\SiteSettings::current()['logo'] ?? null) ? asset('storage/'.$logo) : asset('images/logo-mark.svg') }}" alt="" width="36" height="36" class="{{ $img }} shrink-0 drop-shadow-sm">
    <span class="wordmark {{ $text }} leading-none font-bold tracking-tight">
        @if ($parts)
            <span class="wm-a">{{ $parts[0] }}</span><span class="wm-b">{{ $parts[1] }}</span><span class="wm-c">{{ $parts[2] }}</span>
        @else
            <span class="wm-a">{{ $name }}</span>
        @endif
    </span>
</span>
