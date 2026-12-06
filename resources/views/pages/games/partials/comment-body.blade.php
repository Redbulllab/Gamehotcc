<div class="flex items-center gap-2 text-sm">
    <a href="{{ $c->user->profileUrl() }}" class="shrink-0">
        <img src="{{ $c->user->avatarUrl() }}" alt="" class="size-7 rounded-full bg-ink-700" loading="lazy" width="28" height="28">
    </a>
    <a href="{{ $c->user->profileUrl() }}" class="font-semibold hover:text-brand-400">{{ $c->user->name }}</a>
    <span class="text-xs text-slate-500">Lv {{ $c->user->level }}</span>
    <time class="text-xs text-slate-500" datetime="{{ $c->created_at->toIso8601String() }}">{{ $c->created_at->diffForHumans() }}</time>
    @if ($c->status === \App\Enums\CommentStatus::Pending)
        <span class="rounded bg-amber-500/20 px-1.5 py-0.5 text-[11px] text-amber-300">{{ __('Đang chờ duyệt') }}</span>
    @endif
    @if (auth()->id() === $c->user_id || auth()->user()?->isAdmin())
        <form method="POST" action="{{ route('comments.destroy', $c) }}" class="ml-auto" onsubmit="return confirm(@js(__('Xóa bình luận này?')))">
            @csrf @method('DELETE')
            <button class="text-xs text-slate-500 hover:text-rose-300" aria-label="{{ __('Xóa') }}">{{ __('Xóa') }}</button>
        </form>
    @endif
</div>
<p class="mt-1.5 ml-9 text-sm break-words whitespace-pre-line text-slate-300">{{ $c->body }}</p>
