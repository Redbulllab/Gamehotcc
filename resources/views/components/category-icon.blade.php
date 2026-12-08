@props(['category'])

{{-- Icon danh mục: ảnh đã tải lên (cao bằng cỡ chữ xung quanh), không có thì dùng emoji --}}
@if ($url = $category->iconUrl())
    <img src="{{ $url }}" alt="" aria-hidden="true" loading="lazy" decoding="async"
         {{ $attributes->class('inline-block size-[1.15em] shrink-0 object-contain align-[-0.2em]') }}>
@else
    {{ $category->icon }}
@endif
