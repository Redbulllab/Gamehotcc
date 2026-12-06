<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\User;
use App\Services\Leaderboard\LeaderboardService;
use App\Support\CatalogCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaderboardController extends Controller
{
    public function __construct(private readonly LeaderboardService $boards) {}

    /** Trang tổng: xếp hạng người chơi theo XP + top 3 của từng game */
    public function index(): View
    {
        $data = CatalogCache::remember('leaderboards-index', 120, function () {
            $games = Game::published()->where('leaderboard_enabled', true)->orderByDesc('plays_count')->get();

            return [
                'players' => User::whereNull('banned_at')->where('xp', '>', 0)->orderByDesc('xp')->limit(50)
                    ->get(['id', 'name', 'username', 'email', 'avatar_path', 'level', 'xp']),
                'boards' => $games->map(fn (Game $g) => ['game' => $g, 'top' => $this->boards->top($g, 'week', 3)]),
            ];
        });

        return view('pages.leaderboards.index', $data);
    }

    /** Bảng đầy đủ của 1 game, tab ngày / tuần / mọi thời đại */
    public function show(Request $request, Game $game): View
    {
        abort_unless($game->isPlayable() && $game->leaderboard_enabled, 404);
        $period = $this->period($request);

        return view('pages.leaderboards.show', [
            'game' => $game,
            'period' => $period,
            'rows' => $this->boards->top($game, $period, (int) config('worldgame.leaderboard.size')),
            'me' => $request->user() ? $this->boards->position($game, $request->user()->id, $period) : null,
            'total' => $this->boards->count($game, $period),
        ]);
    }

    /** JSON cho khung BXH trên trang chơi game */
    public function json(Request $request, Game $game): JsonResponse
    {
        abort_unless($game->isPlayable() && $game->leaderboard_enabled, 404);
        $period = $this->period($request);

        return response()->json([
            'period' => $period,
            'rows' => $this->boards->top($game, $period, 10)->map(fn ($r) => [
                'rank' => $r['rank'],
                'name' => $r['user']->name,
                'avatar' => $r['user']->avatarUrl(),
                'url' => $r['user']->profileUrl(),
                'score' => $game->formatScore($r['score']),
                'me' => $r['user']->id === $request->user()?->id,
            ]),
            'me' => ($pos = $request->user() ? $this->boards->position($game, $request->user()->id, $period) : null)
                ? ['rank' => $pos['rank'], 'score' => $game->formatScore($pos['score'])]
                : null,
        ]);
    }

    private function period(Request $request): string
    {
        $period = $request->query('period', 'week');

        return in_array($period, LeaderboardService::PERIODS, true) ? $period : 'week';
    }
}
