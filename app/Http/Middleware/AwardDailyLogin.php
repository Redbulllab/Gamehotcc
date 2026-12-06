<?php

namespace App\Http\Middleware;

use App\Services\Progression\XpService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cộng XP "ghé thăm mỗi ngày" lần đầu người dùng vào site trong ngày + cập nhật last_seen_at */
class AwardDailyLogin
{
    public function __construct(private readonly XpService $xp) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isBanned()) {
            $today = now(config('worldgame.leaderboard.timezone'))->toDateString();

            if ($user->last_daily_xp_on?->toDateString() !== $today) {
                // Cập nhật có điều kiện => 2 request song song không cộng 2 lần
                $claimed = $user->newQuery()->whereKey($user->id)
                    ->where(fn ($q) => $q->whereNull('last_daily_xp_on')->orWhere('last_daily_xp_on', '<>', $today))
                    ->update(['last_daily_xp_on' => $today, 'last_seen_at' => now()]);

                if ($claimed) {
                    $this->xp->award($user, (int) config('worldgame.xp.daily_login'), 'daily_login');
                    $user->last_daily_xp_on = $today;
                }
            } elseif (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(5))) {
                $user->newQuery()->whereKey($user->id)->update(['last_seen_at' => now()]);
            }
        }

        return $next($request);
    }
}
