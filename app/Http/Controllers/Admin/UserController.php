<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\User;
use App\Services\Leaderboard\LeaderboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    use LogsAdminActions;

    public function __construct(private readonly LeaderboardService $boards) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->withCount(['scores as flagged_scores_count' => fn ($q) => $q->where('status', 'flagged')])
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('username', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")))
            ->when($request->query('filter') === 'banned', fn ($q) => $q->whereNotNull('banned_at'))
            ->when($request->query('filter') === 'admins', fn ($q) => $q->where('role', 'admin'))
            ->when($request->query('filter') === 'flagged', fn ($q) => $q->whereHas('scores', fn ($s) => $s->where('status', 'flagged')))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function ban(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isAdmin(), 422, 'Không thể khóa tài khoản quản trị.');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $user->forceFill(['banned_at' => now(), 'ban_reason' => $data['reason']])->save();
        $this->rebuildBoardsOf($user);
        $this->logAction($request, 'user.ban', $user, ['reason' => $data['reason']]);

        return back()->with('success', "Đã khóa {$user->username} và gỡ khỏi bảng xếp hạng.");
    }

    public function unban(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['banned_at' => null, 'ban_reason' => null])->save();
        $this->rebuildBoardsOf($user);
        $this->logAction($request, 'user.unban', $user);

        return back()->with('success', "Đã mở khóa {$user->username}.");
    }

    /** BXH bỏ qua tài khoản bị khóa khi dựng lại => dựng lại các game người này từng có điểm */
    private function rebuildBoardsOf(User $user): void
    {
        Game::whereIn('id', $user->scores()->distinct()->pluck('game_id'))->get()->each(fn (Game $g) => $this->boards->rebuild($g));
    }
}
