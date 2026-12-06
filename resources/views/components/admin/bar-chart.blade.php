@props(['series', 'label' => 'Lượt chơi', 'height' => 220])

{{--
    Biểu đồ cột 1 chuỗi (lượt chơi theo ngày) – SVG thuần.
    Quy tắc: 1 màu (brand-500, đã kiểm tra trên nền tối), cột bo 4px phía trên,
    cách nhau 2px, lưới mờ, tooltip khi rê chuột, kèm bảng số liệu.
--}}
@php
    $data = $series->values();
    $n = max(1, $data->count());
    $max = max(1, (int) $data->max('plays'));
    // Trục y "đẹp": 1, 2, 5 × 10^k
    $mag = 10 ** floor(log10($max));
    $step = collect([1, 2, 5, 10])->map(fn ($m) => $m * $mag)->first(fn ($s) => $max / $s <= 4);
    $top = (int) (ceil($max / $step) * $step);
    $W = 800; $H = $height; $padL = 40; $padB = 22; $padT = 8;
    $plotW = $W - $padL; $plotH = $H - $padB - $padT;
    $slot = $plotW / $n; $gap = 2; $barW = max(1, $slot - $gap);
    $y = fn ($v) => $padT + $plotH - ($v / $top) * $plotH;
    $total = $data->sum('plays');
@endphp

<figure x-data="{ hover: null, rows: @js($data) }" {{ $attributes->class('relative') }}>
    <figcaption class="mb-2 flex items-baseline justify-between text-sm">
        <span class="font-semibold">{{ $label }} theo ngày</span>
        <span class="text-slate-400">Tổng {{ number_format($total, 0, ',', '.') }}</span>
    </figcaption>

    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img" aria-label="{{ $label }} {{ $n }} ngày, tổng {{ $total }}"
         x-on:mouseleave="hover = null">
        {{-- Lưới & nhãn trục y (mờ) --}}
        @for ($v = 0; $v <= $top; $v += $step)
            <line x1="{{ $padL }}" x2="{{ $W }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" stroke="currentColor" class="text-white/10" stroke-width="1" />
            <text x="{{ $padL - 6 }}" y="{{ $y($v) + 4 }}" text-anchor="end" class="fill-slate-500 text-[11px]">{{ number_format($v, 0, ',', '.') }}</text>
        @endfor

        @foreach ($data as $i => $point)
            @php
                $x = $padL + $i * $slot + $gap / 2;
                $h = ($point['plays'] / $top) * $plotH;
                $r = min(4, $barW / 2, $h);
                $base = $padT + $plotH;
            @endphp
            @if ($point['plays'] > 0)
                {{-- Cột: bo tròn 4px ở đầu, phẳng ở đáy --}}
                <path d="M{{ $x }},{{ $base }} V{{ $base - $h + $r }} Q{{ $x }},{{ $base - $h }} {{ $x + $r }},{{ $base - $h }} H{{ $x + $barW - $r }} Q{{ $x + $barW }},{{ $base - $h }} {{ $x + $barW }},{{ $base - $h + $r }} V{{ $base }} Z"
                      fill="#4f6bf6" :opacity="hover === null || hover === {{ $i }} ? 1 : 0.45" />
            @endif
            {{-- Vùng rê chuột: cả cột dọc, rộng hơn cột --}}
            <rect x="{{ $padL + $i * $slot }}" y="{{ $padT }}" width="{{ $slot }}" height="{{ $plotH }}" fill="transparent"
                  x-on:mouseenter="hover = {{ $i }}" />
        @endforeach

        {{-- Nhãn trục x: đầu, giữa, cuối --}}
        @foreach (array_unique([0, intdiv($n - 1, 2), $n - 1]) as $i)
            <text x="{{ $padL + $i * $slot + $slot / 2 }}" y="{{ $H - 6 }}" text-anchor="middle" class="fill-slate-500 text-[11px]">
                {{ \Carbon\Carbon::parse($data[$i]['date'])->format('d/m') }}
            </text>
        @endforeach
    </svg>

    {{-- Tooltip --}}
    <div x-show="hover !== null" x-cloak
         class="pointer-events-none absolute top-8 rounded-lg bg-ink-900 px-3 py-2 text-xs shadow-xl ring-1 ring-white/10"
         :style="`left: clamp(0px, calc(${(hover + 0.5) / rows.length * 95 + 5}% - 60px), calc(100% - 120px))`">
        <div class="text-slate-400" x-text="hover !== null && new Date(rows[hover].date).toLocaleDateString('vi-VN')"></div>
        <div class="font-semibold"><span x-text="hover !== null && rows[hover].plays.toLocaleString('vi-VN')"></span> {{ mb_strtolower($label) }}</div>
    </div>

    <details class="mt-2 text-xs text-slate-400">
        <summary class="cursor-pointer">Xem bảng số liệu</summary>
        <table class="mt-2 w-full max-w-xs">
            @foreach ($data as $point)
                <tr><td class="py-0.5">{{ \Carbon\Carbon::parse($point['date'])->format('d/m/Y') }}</td><td class="text-right tabular-nums">{{ $point['plays'] }}</td></tr>
            @endforeach
        </table>
    </details>
</figure>
