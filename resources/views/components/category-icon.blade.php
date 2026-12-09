@props(['category'])

{{-- Icon danh mục: SVG tô theo màu chữ (mask), ảnh khác hiển thị nguyên bản, không có ảnh thì dùng emoji --}}
@if ($url = $category->iconUrl())
    @if (str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.svg'))
        <span aria-hidden="true" style="--icon: url('{{ $url }}')"
              {{ $attributes->class('wg-svg-icon inline-block size-[1.15em] shrink-0 align-[-0.2em]') }}></span>
    @else
        <img src="{{ $url }}" alt="" aria-hidden="true" loading="lazy" decoding="async"
             {{ $attributes->class('inline-block size-[1.15em] shrink-0 object-contain align-[-0.2em]') }}>
    @endif
@else
    {{ $category->icon }}
@endif
