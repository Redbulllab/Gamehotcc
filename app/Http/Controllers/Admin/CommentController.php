<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommentStatus;
use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Duyệt bình luận */
class CommentController extends Controller
{
    use LogsAdminActions;

    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        return view('admin.comments.index', [
            'status' => $status,
            'comments' => Comment::with(['user:id,name,username,created_at,banned_at', 'game'])
                ->when(in_array($status, CommentStatus::values(), true), fn ($q) => $q->where('status', $status))
                ->latest('id')
                ->paginate(50)
                ->withQueryString(),
            'counts' => Comment::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(CommentStatus::class)]]);
        $new = CommentStatus::from($data['status']);
        $was = $comment->status;

        DB::transaction(function () use ($comment, $new, $was, $request) {
            $comment->forceFill(['status' => $new, 'moderated_by' => $request->user()->id, 'moderated_at' => now()])->save();

            // Giữ comments_count của game khớp số bình luận đã duyệt
            if ($was !== CommentStatus::Approved && $new === CommentStatus::Approved) {
                Game::whereKey($comment->game_id)->increment('comments_count');
            } elseif ($was === CommentStatus::Approved && $new !== CommentStatus::Approved) {
                Game::whereKey($comment->game_id)->where('comments_count', '>', 0)->decrement('comments_count');
            }
        });
        $this->logAction($request, 'comment.'.$new->value, $comment);

        return back()->with('success', 'Đã cập nhật bình luận.');
    }
}
