@php $me = auth()->user(); @endphp

<section class="mt-8 scroll-mt-28" id="comments">
    <h2 class="text-lg font-bold">💬 {{ __('Bình luận') }} <span class="text-slate-500">({{ $game->comments_count }})</span></h2>

    @if (session('comment_status'))
        <div class="mt-3 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-300">{{ session('comment_status') }}</div>
    @endif

    {{-- Ô viết bình luận --}}
    <div class="mt-3">
        @guest
            <div class="rounded-xl border border-dashed border-white/10 p-4 text-center text-sm text-slate-400">
                <a href="{{ route('login', ['redirect' => url()->current().'#comments']) }}" class="font-semibold text-brand-400 hover:underline">{{ __('Đăng nhập') }}</a>
                {{ __('để bình luận.') }}
            </div>
        @else
            @if (! $me->hasVerifiedEmail())
                <div class="rounded-xl border border-dashed border-amber-500/30 p-4 text-sm text-amber-200">
                    {{ __('Xác minh email để bình luận.') }}
                    <a href="{{ route('verification.notice') }}" class="font-semibold underline">{{ __('Xác minh ngay') }}</a>
                </div>
            @else
                <form method="POST" action="{{ route('comments.store', $game->id) }}" class="flex gap-3">
                    @csrf
                    <img src="{{ $me->avatarUrl() }}" alt="" class="size-9 shrink-0 rounded-full bg-ink-700" width="36" height="36">
                    <div class="flex-1">
                        <textarea name="body" rows="2" required minlength="{{ config('worldgame.comments.min_length') }}" maxlength="{{ config('worldgame.comments.max_length') }}"
                                  placeholder="{{ __('Chia sẻ cảm nhận về game…') }}" aria-label="{{ __('Bình luận') }}"
                                  class="w-full rounded-lg border border-white/10 bg-ink-800 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">{{ old('parent_id') ? '' : old('body') }}</textarea>
                        @error('body') <p class="mt-1 text-sm text-rose-400">{{ $message }}</p> @enderror
                        <div class="mt-2 text-right">
                            <button class="rounded-lg bg-brand-500 px-4 py-1.5 text-sm font-semibold hover:bg-brand-600">{{ __('Gửi') }}</button>
                        </div>
                    </div>
                </form>
            @endif
        @endguest
    </div>

    {{-- Danh sách --}}
    <div class="mt-4 space-y-3">
        @forelse ($comments as $comment)
            <article class="rounded-xl bg-ink-800 p-3" id="comment-{{ $comment->id }}" x-data="{ replying: false }">
                @include('pages.games.partials.comment-body', ['c' => $comment])

                @if ($me?->hasVerifiedEmail() && $comment->status === \App\Enums\CommentStatus::Approved)
                    <button type="button" x-on:click="replying = !replying; $nextTick(() => $refs.reply?.focus())"
                            class="mt-1 ml-9 text-xs font-semibold text-slate-400 hover:text-white">{{ __('Trả lời') }}</button>
                    <form x-show="replying" x-cloak method="POST" action="{{ route('comments.store', $game->id) }}" class="mt-2 ml-9">
                        @csrf
                        <input type="hidden" name="parent_id" value="{{ $comment->id }}">
                        <textarea x-ref="reply" name="body" rows="2" required maxlength="{{ config('worldgame.comments.max_length') }}"
                                  placeholder="{{ __('Trả lời :name…', ['name' => $comment->user->name]) }}"
                                  class="w-full rounded-lg border border-white/10 bg-ink-900 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"></textarea>
                        <div class="mt-1 text-right">
                            <button class="rounded-lg bg-brand-500 px-3 py-1 text-xs font-semibold hover:bg-brand-600">{{ __('Gửi trả lời') }}</button>
                        </div>
                    </form>
                @endif

                @if ($comment->replies->isNotEmpty())
                    <div class="mt-3 ml-9 space-y-3 border-l border-white/10 pl-3">
                        @foreach ($comment->replies as $reply)
                            <div id="comment-{{ $reply->id }}">@include('pages.games.partials.comment-body', ['c' => $reply])</div>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <p class="text-sm text-slate-400">{{ __('Chưa có bình luận nào. Hãy là người đầu tiên!') }}</p>
        @endforelse
    </div>
</section>
