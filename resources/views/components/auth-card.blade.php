@props(['title', 'subtitle' => null])

<div class="mx-auto w-full max-w-md">
    <div class="rounded-2xl border border-white/10 bg-ink-800 p-6 shadow-xl sm:p-8">
        <h1 class="text-2xl font-extrabold">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-sm text-slate-400">{{ $subtitle }}</p>
        @endif

        @if (session('status'))
            <div class="mt-4 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-300">{{ session('status') }}</div>
        @endif

        <div class="mt-6">{{ $slot }}</div>
    </div>
    @isset($footer)
        <div class="mt-4 text-center text-sm text-slate-400">{{ $footer }}</div>
    @endisset
</div>
