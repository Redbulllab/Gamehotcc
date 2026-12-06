<?php

namespace App\Services\Play;

use App\Enums\ScoreSort;
use App\Enums\ScoreStatus;
use App\Models\Achievement;
use App\Models\Game;
use App\Models\GameSave;
use App\Models\GameSession;
use App\Models\Score;
use App\Models\User;
use App\Models\UserGameStat;
use App\Services\AntiCheat\ScoreValidator;
use App\Services\Leaderboard\LeaderboardService;
use App\Services\Progression\BadgeService;
use App\Services\Progression\XpService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nghiệp vụ phía server cho mọi lệnh của WG SDK.
 * Controller chỉ lo xác thực token / rate limit; logic nằm ở đây để test dễ.
 */
class GameplayService
{
    public function __construct(
        private readonly ScoreValidator $validator,
        private readonly XpService $xp,
        private readonly LeaderboardService $leaderboard,
        private readonly BadgeService $badges,
    ) {}

    // ------------------------------------------------------------------ Phiên chơi

    public function startSession(Game $game, ?User $user, ?string $guestId, array $client = []): GameSession
    {
        $session = DB::transaction(function () use ($game, $user, $guestId, $client) {
            $session = GameSession::create([
                'game_id' => $game->id,
                'game_version_id' => $game->current_version_id,
                'user_id' => $user?->id,
                'guest_id' => $user ? null : $guestId,
                'started_at' => now(),
                'ip' => $client['ip'] ?? null,
                'device' => $client['device'] ?? null,
            ]);

            Game::whereKey($game->id)->increment('plays_count');

            if ($user) {
                $stat = UserGameStat::firstOrNew(['user_id' => $user->id, 'game_id' => $game->id]);
                $stat->first_played_at ??= now();
                $stat->last_played_at = now();
                $stat->plays_count = ($stat->plays_count ?? 0) + 1;
                $stat->save();
            }

            return $session;
        });

        if ($user) {
            $this->badges->evaluate($user, ['games_played']);
        }

        return $session;
    }

    /**
     * Heartbeat cộng thời gian chơi theo ĐỒNG HỒ SERVER.
     *   start: bắt đầu đếm   tick: cộng dồn   stop: cộng dồn rồi ngừng   end: đóng phiên
     * Khoảng giữa 2 lần bị giới hạn (heartbeat_cap_seconds) => client không thể khai khống.
     *
     * @return array{active_seconds:int, xp?:array}
     */
    public function heartbeat(GameSession $session, string $state): array
    {
        $now = now();
        $added = $this->pendingSeconds($session, $now);

        $session->active_seconds += $added;
        $session->last_heartbeat_at = in_array($state, ['start', 'tick'], true) ? $now : null;
        if ($state === 'end') {
            $session->ended_at = $now;
        }
        $session->save();

        if ($added > 0 && $session->user_id) {
            UserGameStat::where('user_id', $session->user_id)->where('game_id', $session->game_id)
                ->update(['total_seconds' => DB::raw("total_seconds + {$added}"), 'last_played_at' => $now]);
        }

        $result = ['active_seconds' => $session->active_seconds];

        if ($session->active_seconds >= 60 && ! $session->xp_awarded && $session->user_id) {
            $result['xp'] = $this->xp->awardForPlay($session);
        }

        return $result;
    }

    /** Thời gian chơi hiệu dụng tại thời điểm hiện tại (kể cả đoạn đang chạy chưa heartbeat) */
    public function effectiveSeconds(GameSession $session): int
    {
        return $session->active_seconds + $this->pendingSeconds($session, now());
    }

    private function pendingSeconds(GameSession $session, Carbon $now): int
    {
        if (! $session->last_heartbeat_at) {
            return 0;
        }

        $cap = (int) config('worldgame.anticheat.heartbeat_cap_seconds');

        return (int) min(max(0, $session->last_heartbeat_at->diffInSeconds($now)), $cap);
    }

    // ------------------------------------------------------------------ Điểm

    /**
     * @return array{accepted:bool, best:?int, is_best:bool, reason?:string, flagged?:string}
     */
    public function submitScore(GameSession $session, User $user, int $score, ?array $meta = null): array
    {
        $game = $session->game;
        $seconds = $this->effectiveSeconds($session);

        if ($this->validator->tooShort($game, $seconds)) {
            $best = UserGameStat::where(['user_id' => $user->id, 'game_id' => $game->id])->value('best_score');

            return ['accepted' => false, 'best' => $best, 'is_best' => false, 'reason' => 'too_short'];
        }

        $reason = $session->is_flagged ? 'Phiên đã bị đánh dấu nghi vấn' : $this->validator->check($game, $score, $seconds);

        $result = DB::transaction(function () use ($session, $user, $game, $score, $meta, $seconds, $reason) {
            Score::create([
                'game_id' => $game->id,
                'user_id' => $user->id,
                'game_session_id' => $session->id,
                'score' => $score,
                'status' => $reason ? ScoreStatus::Flagged : ScoreStatus::Valid,
                'flag_reason' => $reason,
                'session_seconds' => $seconds,
                'meta' => $meta,
            ]);

            $stat = UserGameStat::firstOrCreate(
                ['user_id' => $user->id, 'game_id' => $game->id],
                ['first_played_at' => now(), 'last_played_at' => now(), 'plays_count' => 1],
            );
            $previousBest = $stat->best_score;

            if ($reason) {
                $session->forceFill(['is_flagged' => true])->save();

                return ['accepted' => true, 'best' => $previousBest, 'is_best' => false, 'flagged' => $reason];
            }

            $better = $previousBest === null
                || ($game->score_sort === ScoreSort::Asc ? $score < $previousBest : $score > $previousBest);
            if ($better) {
                $stat->forceFill(['best_score' => $score])->save();
            }

            return ['accepted' => true, 'best' => $better ? $score : $previousBest, 'is_best' => $better];
        });

        // Redis sau khi transaction commit (MySQL là nguồn sự thật, Redis dựng lại được)
        if ($result['accepted'] && ! isset($result['flagged'])) {
            $this->leaderboard->record($game, $user->id, $score);
            $result['rank'] = $this->leaderboard->position($game, $user->id, 'all')['rank'] ?? null;
        }

        return $result;
    }

    // ------------------------------------------------------------------ Thành tích

    /**
     * @return array{unlocked:bool, already:bool, achievement:?array, xp?:array}
     */
    public function unlockAchievement(GameSession $session, User $user, string $key): array
    {
        $achievement = Achievement::where('game_id', $session->game_id)->where('key', $key)->first();
        if (! $achievement) {
            return ['unlocked' => false, 'already' => false, 'achievement' => null, 'error' => 'unknown_achievement'];
        }

        $inserted = DB::table('user_achievements')->insertOrIgnore([
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
            'game_session_id' => $session->id,
            'unlocked_at' => now(),
        ]);

        $payload = [
            'key' => $achievement->key,
            'name' => $achievement->name,
            'description' => $achievement->description,
            'xp' => $achievement->xp_reward,
        ];

        if (! $inserted) {
            return ['unlocked' => false, 'already' => true, 'achievement' => $payload];
        }

        $achievement->increment('unlocked_count');
        $xp = $this->xp->award($user, $achievement->xp_reward, 'achievement', $achievement);
        $badges = $this->badges->evaluate($user, ['achievements']);

        return ['unlocked' => true, 'already' => false, 'achievement' => $payload, 'xp' => array_merge($xp, [
            'badges' => array_merge($xp['badges'] ?? [], $badges->map(fn ($b) => $b->name)->all()),
        ])];
    }

    /** @return list<string> key các thành tích người chơi đã có trong game */
    public function unlockedKeys(User $user, int $gameId): array
    {
        return $user->achievements()->where('achievements.game_id', $gameId)->pluck('key')->all();
    }

    // ------------------------------------------------------------------ Lưu tiến trình

    public function loadProgress(User $user, int $gameId, string $slot): ?GameSave
    {
        return GameSave::where(['user_id' => $user->id, 'game_id' => $gameId, 'slot' => $slot])->first();
    }

    /**
     * Lưu với khóa lạc quan: nếu client gửi $baseRevision khác bản trên server => xung đột.
     *
     * @throws SaveConflictException
     * @throws SaveLimitException
     */
    public function saveProgress(User $user, int $gameId, string $slot, string $data, ?int $baseRevision = null): GameSave
    {
        return DB::transaction(function () use ($user, $gameId, $slot, $data, $baseRevision) {
            $save = GameSave::where(['user_id' => $user->id, 'game_id' => $gameId, 'slot' => $slot])->lockForUpdate()->first();

            if (! $save) {
                $slots = GameSave::where(['user_id' => $user->id, 'game_id' => $gameId])->count();
                if ($slots >= config('worldgame.saves.max_slots')) {
                    throw new SaveLimitException('Vượt số slot lưu tối đa.');
                }

                return GameSave::create(['user_id' => $user->id, 'game_id' => $gameId, 'slot' => $slot, 'data' => $data, 'revision' => 1]);
            }

            if ($baseRevision !== null && $baseRevision !== $save->revision) {
                throw new SaveConflictException($save);
            }

            $save->forceFill(['data' => $data, 'revision' => $save->revision + 1])->save();

            return $save;
        });
    }
}
