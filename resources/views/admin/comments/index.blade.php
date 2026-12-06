@extends('layouts.admin')

@section('title', 'Bình luận')

@section('content')
    <h1 class="text-xl font-bold">Bình luận</h1>

    <nav class="mt-4 flex flex-wrap gap-1 text-sm">
        @foreach (['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'spam' => 'Spam'] as $k => $v)
            <a href="?status={{ $k }}" class="rounded-full px-3 py-1 {{ $status === $k ? 'bg-brand-500 font-semibold' : 'bg-ink-800 text-slate-300' }}">{{ $v }} ({{ $counts[$k] ?? 0 }})</a>
        @endforeach
    </nav>

    <div class="mt-4 space-y-2">
        @forelse ($comments as $c)
            <div class="rounded-xl bg-ink-800 p-3">
                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
                    <a href="{{ $c->user->profileUrl() }}" target="_blank" class="font-semibold text-slate-200 hover:text-brand-400">{{ $c->user->username }}</a>
                    <span>tạo TK {{ $c->user->created_at->diffForHumans() }}</span>
                    <span>·</span>
                    @if ($c->game)<a href="{{ $c->game->url('vi') }}#comment-{{ $c->id }}" target="_blank" class="hover:text-white">{{ $c->game->getTranslation('name', 'vi') }}</a>@endif
                    <span>· {{ $c->created_at->format('d/m/Y H:i') }}</span>
                    @if ($c->parent_id)<span class="rounded bg-ink-700 px-1">trả lời</span>@endif
                    <span class="text-slate-600">IP {{ $c->ip }}</span>
                </div>
                <p class="mt-2 text-sm break-words whitespace-pre-line">{{ $c->body }}</p>
                <div class="mt-2 flex flex-wrap gap-1 text-xs">
                    @foreach (['approved' => ['Duyệt', 'bg-emerald-600 hover:bg-emerald-500'], 'rejected' => ['Từ chối', 'bg-ink-700 hover:bg-ink-900'], 'spam' => ['Spam', 'bg-rose-600 hover:bg-rose-500']] as $k => [$label, $cls])
                        @if ($c->status->value !== $k)
                            <form method="POST" action="{{ route('admin.comments.update', $c) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $k }}"><button class="rounded px-2.5 py-1 {{ $cls }}">{{ $label }}</button></form>
                        @endif
                    @endforeach
                    @unless ($c->user->banned_at)
                        <a href="{{ route('admin.users.index', ['q' => $c->user->username]) }}" class="rounded px-2.5 py-1 text-slate-400 hover:text-white">Khóa người dùng…</a>
                    @endunless
                </div>
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-white/10 p-8 text-center text-slate-400">Không có bình luận nào.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $comments->links() }}</div>
@endsection
