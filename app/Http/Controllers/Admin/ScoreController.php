<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ScoreStatus;
use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Score;
use App\Services\Leaderboard\LeaderboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Quản lý điểm: duyệt điểm nghi vấn, gỡ điểm gian lận (BXH dựng lại từ MySQL) */
class ScoreController extends Controller
{
    use LogsAdminActions;

    public function __construct(private readonly LeaderboardService $boards) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', 'flagged');

        $scores = Score::with(['user:id,name,username,banned_at', 'game'])
            ->when(in_array($status, ScoreStatus::values(), true), fn ($q) => $q->where('status', $status))
            ->when($request->query('game'), fn ($q, $id) => $q->where('game_id', $id))
            ->when($request->query('user'), fn ($q, $u) => $q->whereHas('user', fn ($w) => $w->where('username', $u)))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.scores.index', [
            'scores' => $scores,
            'status' => $status,
            'games' => Game::orderBy('slug')->get(['id', 'slug', 'name']),
            'flaggedCount' => Score::where('status', ScoreStatus::Flagged)->count(),
        ]);
    }

    public function update(Request $request, Score $score): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in([ScoreStatus::Valid->value, ScoreStatus::Removed->value])]]);
        $old = $score->status;

        $score->forceFill(['status' => $data['status']])->save();
        // Gỡ hoặc thêm điểm => dựng lại BXH của game từ MySQL cho chính xác (game đã xóa mềm thì không còn BXH)
        if ($score->game) {
            $this->boards->rebuild($score->game);
        }
        $this->logAction($request, 'score.'.$data['status'], $score, ['from' => $old->value, 'score' => $score->score]);

        return back()->with('success', $data['status'] === 'valid' ? 'Đã duyệt điểm.' : 'Đã gỡ điểm khỏi bảng xếp hạng.');
    }

    /** Gỡ mọi điểm của 1 người chơi trong 1 game */
    public function purgeUser(Request $request, Score $score): RedirectResponse
    {
        $count = Score::where('game_id', $score->game_id)->where('user_id', $score->user_id)
            ->where('status', '!=', ScoreStatus::Removed)->update(['status' => ScoreStatus::Removed]);
        if ($score->game) {
            $this->boards->rebuild($score->game);
        }
        $this->logAction($request, 'score.purge_user', $score->user, ['game_id' => $score->game_id, 'count' => $count]);

        return back()->with('success', "Đã gỡ {$count} điểm của {$score->user->username} trong game này.");
    }
}
