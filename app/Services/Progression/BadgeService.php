<?php

namespace App\Services\Progression;

use App\Models\Badge;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Trao huy hiệu toàn site theo tiêu chí trong badges.criteria:
 *   {"type":"games_played","value":5}   chơi N game khác nhau
 *   {"type":"level","value":10}          đạt cấp N
 *   {"type":"achievements","value":10}   mở N thành tích
 *   {"type":"weekly_top","value":1}      top 1 bảng tuần (trao bởi lệnh leaderboard:award-weekly)
 */
class BadgeService
{
    /** @return Collection<int, Badge> huy hiệu vừa được trao */
    public function evaluate(User $user, ?array $onlyTypes = null): Collection
    {
        $badges = Cache::remember('badges:all', 600, fn () => Badge::orderBy('sort_order')->get());
        $owned = DB::table('user_badges')->where('user_id', $user->id)->pluck('badge_id')->all();

        $stats = [];
        $awarded = collect();

        foreach ($badges as $badge) {
            $type = $badge->criteria['type'] ?? null;
            if (in_array($badge->id, $owned, true) || ! $type || $type === 'weekly_top') {
                continue;
            }
            if ($onlyTypes && ! in_array($type, $onlyTypes, true)) {
                continue;
            }

            $stats[$type] ??= $this->stat($user, $type);
            if ($stats[$type] >= (int) ($badge->criteria['value'] ?? PHP_INT_MAX)) {
                $awarded->push($this->grant($user, $badge));
            }
        }

        return $awarded->filter()->values();
    }

    public function grant(User $user, Badge $badge): ?Badge
    {
        $inserted = DB::table('user_badges')->insertOrIgnore([
            'user_id' => $user->id, 'badge_id' => $badge->id, 'awarded_at' => now(),
        ]);

        return $inserted ? $badge : null;
    }

    private function stat(User $user, string $type): int
    {
        return match ($type) {
            'games_played' => $user->gameStats()->count(),
            'level' => (int) $user->level,
            'achievements' => $user->achievements()->count(),
            default => 0,
        };
    }
}
