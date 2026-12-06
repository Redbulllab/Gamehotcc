<?php

namespace App\Services\Analytics;

use App\Models\Game;
use App\Models\GameDailyStat;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Tổng hợp thống kê theo ngày (giờ địa phương – LEADERBOARD_TIMEZONE) vào game_daily_stats.
 * Trang quản trị chỉ đọc bảng tổng hợp, không quét game_sessions.
 *
 * "Người chơi" = tài khoản HOẶC khách (guest_id cookie).
 * Tỉ lệ quay lại D1/D7 của ngày C = % người chơi MỚI ngày C có chơi lại đúng ngày C+1 / C+7.
 */
class StatsAggregator
{
    public function timezone(): string
    {
        return config('worldgame.leaderboard.timezone');
    }

    /** Ngày (địa phương) => khoảng thời gian UTC [from, to) */
    public function range(CarbonImmutable $day): array
    {
        $start = CarbonImmutable::parse($day->toDateString(), $this->timezone())->startOfDay();

        return [$start->utc(), $start->addDay()->utc()];
    }

    /** Biểu thức định danh người chơi (tài khoản hoặc khách), tương thích MySQL & SQLite */
    private function identity(): string
    {
        return DB::getDriverName() === 'mysql'
            ? "COALESCE(CONCAT('u', user_id), CONCAT('g', guest_id))"
            : "COALESCE('u' || user_id, 'g' || guest_id)";
    }

    /** Tổng hợp 1 ngày cho mọi game + cập nhật retention của các nhóm D-1, D-7 */
    public function aggregate(CarbonImmutable $day): void
    {
        $day = CarbonImmutable::parse($day->toDateString(), $this->timezone());

        foreach (Game::withTrashed()->pluck('id') as $gameId) {
            $row = $this->compute($gameId, $day);
            if ($row['plays'] > 0 || GameDailyStat::where(['game_id' => $gameId, 'date' => $day->toDateString()])->exists()) {
                GameDailyStat::updateOrCreate(['game_id' => $gameId, 'date' => $day->toDateString()], $row);
            }

            foreach ([1 => 'retention_d1', 7 => 'retention_d7'] as $offset => $column) {
                $cohortDay = $day->subDays($offset);
                $rate = $this->retention($gameId, $cohortDay, $offset);
                if ($rate !== null) {
                    GameDailyStat::where(['game_id' => $gameId, 'date' => $cohortDay->toDateString()])->update([$column => $rate]);
                }
            }
        }
    }

    /** @return array{plays:int, unique_players:int, new_players:int, returning_players:int, total_seconds:int, avg_seconds:int} */
    public function compute(int $gameId, CarbonImmutable $day): array
    {
        [$from, $to] = $this->range($day);
        $id = $this->identity();

        $base = DB::table('game_sessions')->where('game_id', $gameId)->where('started_at', '>=', $from)->where('started_at', '<', $to);

        $agg = (clone $base)->selectRaw("COUNT(*) as plays, COUNT(DISTINCT {$id}) as players, COALESCE(SUM(active_seconds), 0) as seconds, SUM(CASE WHEN active_seconds > 0 THEN 1 ELSE 0 END) as active_plays")->first();
        $new = count($this->newIdentities($gameId, $day));

        return [
            'plays' => (int) $agg->plays,
            'unique_players' => (int) $agg->players,
            'new_players' => $new,
            'returning_players' => max(0, (int) $agg->players - $new),
            'total_seconds' => (int) $agg->seconds,
            'avg_seconds' => $agg->active_plays ? (int) round($agg->seconds / $agg->active_plays) : 0,
        ];
    }

    /** @return list<string> định danh người chơi lần đầu chơi game vào ngày $day */
    public function newIdentities(int $gameId, CarbonImmutable $day): array
    {
        [$from, $to] = $this->range($day);
        $id = $this->identity();

        return DB::table('game_sessions')
            ->where('game_id', $gameId)
            ->whereRaw("{$id} IS NOT NULL")
            ->groupByRaw($id)
            ->havingRaw('MIN(started_at) >= ? AND MIN(started_at) < ?', [$from, $to])
            ->selectRaw("{$id} as identity")
            ->pluck('identity')
            ->all();
    }

    /** % người mới ngày $cohortDay quay lại đúng ngày +$offset; null nếu nhóm rỗng */
    public function retention(int $gameId, CarbonImmutable $cohortDay, int $offset): ?float
    {
        $cohort = $this->newIdentities($gameId, $cohortDay);
        if (! $cohort) {
            return null;
        }

        [$from, $to] = $this->range($cohortDay->addDays($offset));
        $id = $this->identity();

        $returned = 0;
        foreach (array_chunk($cohort, 1000) as $chunk) {
            $returned += DB::table('game_sessions')
                ->where('game_id', $gameId)
                ->where('started_at', '>=', $from)->where('started_at', '<', $to)
                ->whereIn(DB::raw($id), $chunk)
                ->distinct()
                ->count(DB::raw($id));
        }

        return round($returned / count($cohort) * 100, 2);
    }
}
