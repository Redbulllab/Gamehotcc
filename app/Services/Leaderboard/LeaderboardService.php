<?php

namespace App\Services\Leaderboard;

use App\Enums\ScoreSort;
use App\Enums\ScoreStatus;
use App\Models\Game;
use App\Models\Score;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Bảng xếp hạng trên Redis sorted set (member = user_id, score = điểm tốt nhất).
 *
 *   lb:{game}:all            mọi thời đại
 *   lb:{game}:d:{Ymd}        hôm nay   (TTL 3 ngày)
 *   lb:{game}:w:{oW}         tuần ISO  (TTL 15 ngày)
 *
 * Game "thấp là tốt" (score_sort = asc) lưu điểm ÂM => mọi bảng đều xếp ZREVRANGE.
 * MySQL (bảng scores) là nguồn sự thật: rebuild() dựng lại bất cứ lúc nào.
 */
class LeaderboardService
{
    public const PERIODS = ['day', 'week', 'all'];

    /** Chỉ ghi khi điểm mới TỐT HƠN (Redis 5 chưa có ZADD GT) – nguyên tử nhờ Lua */
    private const LUA_SET_IF_BETTER = <<<'LUA'
        local cur = redis.call('ZSCORE', KEYS[1], ARGV[2])
        local improved = 0
        if (not cur) or (tonumber(ARGV[1]) > tonumber(cur)) then
            redis.call('ZADD', KEYS[1], ARGV[1], ARGV[2])
            improved = 1
        end
        if tonumber(ARGV[3]) > 0 then
            redis.call('EXPIRE', KEYS[1], ARGV[3])
        end
        return improved
        LUA;

    public function key(Game|int $game, string $period, ?CarbonImmutable $at = null): string
    {
        $id = $game instanceof Game ? $game->id : $game;
        $at ??= $this->now();

        return match ($period) {
            'day' => "lb:{$id}:d:".$at->format('Ymd'),
            'week' => "lb:{$id}:w:".$at->format('oW'),
            'all' => "lb:{$id}:all",
        };
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('worldgame.leaderboard.timezone'));
    }

    /** Ghi điểm hợp lệ vào cả 3 bảng. @return array<string,bool> bảng nào được cải thiện */
    public function record(Game $game, int $userId, int $score, ?CarbonImmutable $at = null): array
    {
        $at = ($at ?? $this->now())->setTimezone(config('worldgame.leaderboard.timezone'));
        $stored = $this->toStored($game, $score);
        $ttl = [
            'day' => config('worldgame.leaderboard.daily_ttl_days') * 86400,
            'week' => config('worldgame.leaderboard.weekly_ttl_days') * 86400,
            'all' => 0,
        ];

        $improved = [];
        foreach (self::PERIODS as $period) {
            $improved[$period] = (bool) Redis::eval(self::LUA_SET_IF_BETTER, 1, $this->key($game, $period, $at), $stored, $userId, $ttl[$period]);
        }

        return $improved;
    }

    /**
     * @return Collection<int, array{rank:int, user:User, score:int}>
     */
    public function top(Game $game, string $period = 'all', int $limit = 10): Collection
    {
        // Lấy dư để bù cho tài khoản bị khóa (bị lọc bên dưới)
        $raw = Redis::zrevrange($this->key($game, $period), 0, $limit + 9, ['withscores' => true]);
        if (! $raw) {
            return collect();
        }

        $users = User::whereIn('id', array_keys($raw))->whereNull('banned_at')
            ->get(['id', 'name', 'username', 'email', 'avatar_path', 'level'])->keyBy('id');

        $rows = collect();
        foreach ($raw as $userId => $stored) {
            if ($user = $users->get((int) $userId)) {
                $rows->push(['rank' => $rows->count() + 1, 'user' => $user, 'score' => $this->fromStored($game, $stored)]);
            }
            if ($rows->count() >= $limit) {
                break;
            }
        }

        return $rows;
    }

    /** @return array{rank:int, score:int}|null */
    public function position(Game $game, int $userId, string $period = 'all'): ?array
    {
        $key = $this->key($game, $period);
        $rank = Redis::zrevrank($key, $userId);
        if ($rank === null || $rank === false) {
            return null;
        }

        return ['rank' => (int) $rank + 1, 'score' => $this->fromStored($game, Redis::zscore($key, $userId))];
    }

    public function count(Game $game, string $period = 'all'): int
    {
        return (int) Redis::zcard($this->key($game, $period));
    }

    /** Gỡ người chơi khỏi mọi bảng của game (khi khóa tài khoản / xóa điểm gian lận) */
    public function forgetUser(Game $game, int $userId): void
    {
        foreach (self::PERIODS as $period) {
            Redis::zrem($this->key($game, $period), $userId);
        }
    }

    /**
     * Dựng lại 3 bảng hiện tại từ MySQL (điểm hợp lệ, tài khoản không bị khóa).
     */
    public function rebuild(Game $game): void
    {
        $tz = config('worldgame.leaderboard.timezone');
        $now = $this->now();
        $ranges = [
            'all' => null,
            'week' => $now->startOfWeek()->utc(),
            'day' => $now->startOfDay()->utc(),
        ];

        foreach ($ranges as $period => $since) {
            $key = $this->key($game, $period, $now);
            $agg = $game->score_sort === ScoreSort::Asc ? 'MIN' : 'MAX';

            $best = Score::query()
                ->join('users', 'users.id', '=', 'scores.user_id')
                ->whereNull('users.banned_at')
                ->where('scores.game_id', $game->id)
                ->where('scores.status', ScoreStatus::Valid)
                ->when($since, fn ($q) => $q->where('scores.created_at', '>=', $since))
                ->groupBy('scores.user_id')
                ->pluck(DB::raw("{$agg}(scores.score) as best"), 'scores.user_id');

            Redis::del($key);
            foreach ($best->chunk(500, true) as $chunk) {
                $members = [];
                foreach ($chunk as $userId => $score) {
                    $members[$userId] = $this->toStored($game, (int) $score);
                }
                Redis::zadd($key, $members);
            }
            if ($period !== 'all' && $best->isNotEmpty()) {
                Redis::expire($key, config("worldgame.leaderboard.".($period === 'day' ? 'daily' : 'weekly').'_ttl_days') * 86400);
            }
        }
    }

    private function toStored(Game $game, int $score): int
    {
        return $game->score_sort === ScoreSort::Asc ? -$score : $score;
    }

    private function fromStored(Game $game, string|float|int $stored): int
    {
        $value = (int) round((float) $stored);

        return $game->score_sort === ScoreSort::Asc ? -$value : $value;
    }
}
