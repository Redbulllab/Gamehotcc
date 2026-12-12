<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommentStatus;
use App\Enums\ReportStatus;
use App\Enums\ScoreStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\Game;
use App\Models\GameDailyStat;
use App\Models\GameReport;
use App\Models\Score;
use App\Models\User;
use App\Services\Analytics\StatsAggregator;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly StatsAggregator $stats) {}

    public function index(): View
    {
        $tz = $this->stats->timezone();
        $today = CarbonImmutable::now($tz);
        [$from] = $this->stats->range($today);

        $sessions = DB::table('game_sessions')->where('started_at', '>=', $from)
            ->selectRaw('COUNT(*) AS plays, COUNT(DISTINCT COALESCE(user_id, guest_id)) AS players')->first();

        return view('admin.dashboard', [
            'today' => [
                'plays' => (int) $sessions->plays,
                'players' => (int) $sessions->players,
                'new_users' => User::where('created_at', '>=', $from)->count(),
            ],
            'todo' => [
                'comments' => Comment::where('status', CommentStatus::Pending)->count(),
                'reports' => GameReport::where('status', ReportStatus::Open)->count(),
                'scores' => Score::where('status', ScoreStatus::Flagged)->count(),
                'messages' => ContactMessage::whereNull('read_at')->count(),
            ],
            'totals' => [
                'users' => User::count(),
                'games' => Game::published()->count(),
            ],
            'series' => $this->dailyPlays(null, 30),
        ]);
    }

    /** Trang thống kê: bảng theo game (30 ngày) + biểu đồ lượt chơi theo ngày của game được chọn */
    public function stats(Request $request): View
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $since = CarbonImmutable::now($this->stats->timezone())->subDays($days)->toDateString();
        $game = $request->query('game') ? Game::find($request->query('game')) : null;

        $rows = GameDailyStat::query()
            ->where('date', '>=', $since)
            ->groupBy('game_id')
            ->selectRaw('game_id, SUM(plays) as plays, SUM(unique_players) as player_days, SUM(new_players) as new_players,
                SUM(total_seconds) as seconds, AVG(retention_d1) as d1, AVG(retention_d7) as d7')
            ->get()
            ->keyBy('game_id');

        $games = Game::withTrashed()->whereIn('id', $rows->keys())->get()->keyBy('id');

        return view('admin.stats', [
            'days' => $days,
            'game' => $game,
            'rows' => $rows->map(fn ($r) => ['game' => $games[$r->game_id] ?? null] + (array) $r->getAttributes())
                ->filter(fn ($r) => $r['game'])->sortByDesc('plays')->values(),
            'series' => $this->dailyPlays($game?->id, $days),
            'allGames' => Game::orderBy('slug')->get(['id', 'slug', 'name']),
            'lastAggregated' => GameDailyStat::max('date'),
        ]);
    }

    /** @return Collection<int, array{date:string, plays:int}> đủ mọi ngày (ngày trống = 0) */
    private function dailyPlays(?int $gameId, int $days): Collection
    {
        $end = CarbonImmutable::now($this->stats->timezone())->subDay();
        $start = $end->subDays($days - 1);

        $data = GameDailyStat::query()
            ->when($gameId, fn ($q) => $q->where('game_id', $gameId))
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('date')
            ->selectRaw('date, SUM(plays) as plays')
            ->pluck('plays', 'date')
            ->mapWithKeys(fn ($v, $k) => [substr((string) $k, 0, 10) => (int) $v]);

        return collect(range(0, $days - 1))->map(function ($i) use ($start, $data) {
            $date = $start->addDays($i)->toDateString();

            return ['date' => $date, 'plays' => $data[$date] ?? 0];
        });
    }
}
