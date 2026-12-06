@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Phân trang') }}" class="flex flex-wrap items-center justify-center gap-1 text-sm">
        @if ($paginator->onFirstPage())
            <span class="rounded-lg px-3 py-2 text-slate-600">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg bg-ink-800 px-3 py-2 hover:bg-ink-700" aria-label="{{ __('Trang trước') }}">‹</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-2 text-slate-500">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="rounded-lg bg-brand-500 px-3 py-2 font-semibold">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="rounded-lg bg-ink-800 px-3 py-2 hover:bg-ink-700">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg bg-ink-800 px-3 py-2 hover:bg-ink-700" aria-label="{{ __('Trang sau') }}">›</a>
        @else
            <span class="rounded-lg px-3 py-2 text-slate-600">›</span>
        @endif
    </nav>
@endif
