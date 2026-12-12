<?php

namespace App\Http\Controllers\Web;

use App\Enums\CommentStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class CommentController extends Controller
{
    public function store(Request $request, Game $game): RedirectResponse
    {
        abort_unless($game->isPlayable(), 404);
        $user = $request->user();
        $cfg = config('worldgame.comments');

        $data = $request->validate([
            'body' => ['required', 'string', 'min:'.$cfg['min_length'], 'max:'.$cfg['max_length']],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $key = 'comment:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, $cfg['per_minute'])) {
            return $this->back($game)->withErrors(['body' => __('Bạn bình luận quá nhanh, thử lại sau ít phút.')])->withInput();
        }
        RateLimiter::hit($key, 60);

        // Chỉ trả lời 1 cấp: trả lời một câu trả lời => gắn vào bình luận gốc
        $parentId = null;
        if (! empty($data['parent_id'])) {
            $parent = Comment::where('game_id', $game->id)->approved()->find($data['parent_id']);
            abort_unless($parent, 422);
            $parentId = $parent->parent_id ?? $parent->id;
        }

        $body = trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r\n", "\n", $data['body'])));
        $status = $this->needsReview($body, $user) ? CommentStatus::Pending : CommentStatus::Approved;

        DB::transaction(function () use ($game, $user, $parentId, $body, $status, $request) {
            Comment::create([
                'game_id' => $game->id,
                'user_id' => $user->id,
                'parent_id' => $parentId,
                'body' => $body,
                'status' => $status,
                'ip' => $request->ip(),
            ]);
            if ($status === CommentStatus::Approved) {
                Game::whereKey($game->id)->increment('comments_count');
            }
        });

        return $this->back($game)->with('comment_status', $status === CommentStatus::Approved
            ? __('Đã đăng bình luận.')
            : __('Bình luận của bạn đang chờ duyệt.'));
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        abort_unless($comment->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        DB::transaction(function () use ($comment) {
            $approved = $comment->status === CommentStatus::Approved;
            $replies = $comment->replies()->approved()->count();
            $comment->replies()->delete();
            $comment->delete();
            $removed = ($approved ? 1 : 0) + $replies;
            if ($removed) {
                Game::whereKey($comment->game_id)->where('comments_count', '>=', $removed)->decrement('comments_count', $removed);
            }
        });

        return $this->back($comment->game)->with('comment_status', __('Đã xóa bình luận.'));
    }

    /** Lọc spam đơn giản: có liên kết, hoặc tài khoản quá mới => chờ duyệt */
    private function needsReview(string $body, $user): bool
    {
        $cfg = config('worldgame.comments');

        return $cfg['require_approval']
            || preg_match('~(https?://|www\.|\b[\w-]+\.(com|net|vn|io|xyz|ru)\b)~i', $body)
            || $user->created_at->gt(now()->subHours($cfg['new_account_hours']));
    }

    private function back(?Game $game): RedirectResponse
    {
        return redirect()->to(url()->previous($game?->url() ?? '/').'#comments');
    }
}
