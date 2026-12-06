<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Services\Leaderboard\LeaderboardService;
use Illuminate\Console\Command;

/** Dựng lại BXH Redis từ MySQL (sau khi mất Redis, xóa điểm gian lận, khóa tài khoản...) */
class RebuildLeaderboards extends Command
{
    protected $signature = 'leaderboard:rebuild {slug? : Chỉ dựng lại 1 game}';

    protected $description = 'Dựng lại bảng xếp hạng Redis (hôm nay, tuần này, mọi thời đại) từ bảng scores';

    public function handle(LeaderboardService $boards): int
    {
        $games = Game::query()->when($this->argument('slug'), fn ($q, $slug) => $q->where('slug', $slug))->get();

        foreach ($games as $game) {
            $boards->rebuild($game);
            $this->line(sprintf('✔ %-25s all=%d week=%d day=%d', $game->slug,
                $boards->count($game, 'all'), $boards->count($game, 'week'), $boards->count($game, 'day')));
        }

        return self::SUCCESS;
    }
}
