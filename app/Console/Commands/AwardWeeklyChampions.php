<?php

namespace App\Console\Commands;

use App\Models\Badge;
use App\Models\Game;
use App\Models\User;
use App\Services\Leaderboard\LeaderboardService;
use App\Services\Progression\BadgeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

/**
 * Trao huy hiệu "weekly_top" cho người đứng #1 bảng tuần VỪA KẾT THÚC của mỗi game.
 * Lên lịch sáng thứ Hai (routes/console.php).
 */
class AwardWeeklyChampions extends Command
{
    protected $signature = 'leaderboard:award-weekly';

    protected $description = 'Trao huy hiệu Nhà vô địch cho top 1 bảng xếp hạng tuần trước';

    public function handle(LeaderboardService $boards, BadgeService $badges): int
    {
        $badge = Badge::where('criteria->type', 'weekly_top')->first();
        if (! $badge) {
            $this->warn('Chưa có huy hiệu loại weekly_top.');

            return self::SUCCESS;
        }

        $lastWeek = $boards->now()->subWeek();

        foreach (Game::published()->where('leaderboard_enabled', true)->get() as $game) {
            $top = Redis::zrevrange($boards->key($game, 'week', $lastWeek), 0, 0);
            $user = $top ? User::whereNull('banned_at')->find((int) $top[0]) : null;

            if ($user && $badges->grant($user, $badge)) {
                $this->line("🏆 {$game->slug}: {$user->username}");
            }
        }

        return self::SUCCESS;
    }
}
