<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameSession;
use App\Services\AntiCheat\InvalidSessionTokenException;
use App\Services\AntiCheat\SessionToken;
use App\Services\Multiplayer\MatchTicket;
use App\Services\Play\GameplayService;
use App\Services\Play\SaveConflictException;
use App\Services\Play\SaveLimitException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * API mà HOST BRIDGE (trang cha, cùng origin) gọi thay cho game.
 * Game trong iframe không bao giờ gọi trực tiếp các endpoint này.
 */
class PlayController extends Controller
{
    public const GUEST_COOKIE = 'wg_gid';

    public function __construct(
        private readonly GameplayService $play,
        private readonly SessionToken $tokens,
    ) {}

    /** Tạo phiên chơi khi SDK gọi init() */
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'game_id' => ['required', 'integer'],
            'locale' => ['nullable', 'in:'.implode(',', \App\Support\Localization::locales())],
        ]);
        // Ngôn ngữ của trang đang chơi => SDK/game hiển thị đúng ngôn ngữ, tên game đúng bản dịch
        if (! empty($data['locale'])) {
            app()->setLocale($data['locale']);
        }
        $game = Game::findOrFail($data['game_id']);
        $user = $request->user();

        $allowed = ! $game->embed_url && ($game->isPlayable() || ($user?->isAdmin() && $game->current_version_id));
        abort_unless($allowed, 404);
        if ($user?->isBanned()) {
            $user = null; // tài khoản bị khóa: chơi như khách, không ghi nhận gì
        }

        $guestId = $request->cookie(self::GUEST_COOKIE);
        if (! $user && ! Str::isUuid((string) $guestId)) {
            $guestId = (string) Str::uuid();
            Cookie::queue(self::GUEST_COOKIE, $guestId, 60 * 24 * 365);
        }

        $session = $this->play->startSession($game, $user, $user ? null : $guestId, [
            'ip' => $request->ip(),
            'device' => $this->device((string) $request->userAgent()),
        ]);

        return response()->json([
            'session_id' => $session->id,
            'token' => $this->tokens->issue($session),
            'locale' => app()->getLocale(),
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'avatar' => $user->avatarUrl(),
                'level' => $user->level,
                'xp' => $user->xp,
            ] : null,
            'game' => [
                'id' => $game->id,
                'slug' => $game->slug,
                'name' => $game->name,
                'leaderboard' => $game->leaderboard_enabled,
            ],
            'achievements' => $user ? $this->play->unlockedKeys($user, $game->id) : [],
            'heartbeat_seconds' => (int) config('worldgame.anticheat.heartbeat_seconds'),
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $data = $request->validate(['state' => ['required', 'in:start,tick,stop,end']]);
        $session = $this->session($request, allowGuest: true, allowEnded: $data['state'] === 'end');

        return response()->json($this->play->heartbeat($session, $data['state']));
    }

    public function score(Request $request): JsonResponse
    {
        $data = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:9007199254740991'],
            'meta' => ['nullable', 'array'],
        ]);
        $session = $this->session($request);

        if (! $session->game->leaderboard_enabled) {
            return $this->error('leaderboard_disabled', 'Game này không có bảng xếp hạng.', 422);
        }
        if (strlen(json_encode($data['meta'] ?? [])) > 2048) {
            return $this->error('meta_too_large', 'meta tối đa 2KB.', 422);
        }

        $key = "score:{$session->user_id}:{$session->game_id}";
        if (RateLimiter::tooManyAttempts($key, (int) config('worldgame.anticheat.score_rate_per_minute'))) {
            return $this->error('rate_limited', 'Gửi điểm quá nhanh.', 429);
        }
        RateLimiter::hit($key, 60);

        $result = $this->play->submitScore($session, $request->user(), (int) $data['score'], $data['meta'] ?? null);

        // Không tiết lộ lý do nghi vấn cho client (trừ khi debug)
        $flagged = $result['flagged'] ?? null;
        unset($result['flagged']);
        if ($flagged && config('app.debug')) {
            $result['debug_flag'] = $flagged;
        }

        return response()->json($result);
    }

    public function achievement(Request $request): JsonResponse
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:60']]);
        $session = $this->session($request);

        $key = "achievement:{$session->user_id}";
        if (RateLimiter::tooManyAttempts($key, (int) config('worldgame.anticheat.achievement_rate_per_minute'))) {
            return $this->error('rate_limited', 'Quá nhiều yêu cầu.', 429);
        }
        RateLimiter::hit($key, 60);

        $result = $this->play->unlockAchievement($session, $request->user(), $data['key']);
        if (($result['error'] ?? null) === 'unknown_achievement') {
            return $this->error('unknown_achievement', "Không có thành tích '{$data['key']}' cho game này.", 404);
        }

        return response()->json($result);
    }

    public function loadSave(Request $request): JsonResponse
    {
        $data = $request->validate(['slot' => ['nullable', 'string', 'max:30', 'regex:/^[\w-]+$/']]);
        $session = $this->session($request);

        $save = $this->play->loadProgress($request->user(), $session->game_id, $data['slot'] ?? 'default');

        return response()->json([
            'data' => $save?->data,
            'revision' => $save?->revision,
            'updated_at' => $save?->updated_at?->toIso8601String(),
        ]);
    }

    public function storeSave(Request $request): JsonResponse
    {
        $maxBytes = (int) config('worldgame.saves.max_kb') * 1024;
        $data = $request->validate([
            'slot' => ['nullable', 'string', 'max:30', 'regex:/^[\w-]+$/'],
            'data' => ['required', 'string', 'max:'.$maxBytes],
            'revision' => ['nullable', 'integer', 'min:1'],
        ]);
        $session = $this->session($request);

        if (! json_validate($data['data'])) {
            return $this->error('invalid_json', 'Dữ liệu lưu phải là JSON.', 422);
        }

        try {
            $save = $this->play->saveProgress(
                $request->user(), $session->game_id, $data['slot'] ?? 'default', $data['data'], $data['revision'] ?? null
            );
        } catch (SaveConflictException $e) {
            return response()->json([
                'error' => 'save_conflict',
                'message' => 'Bản lưu trên máy chủ mới hơn.',
                'current' => ['data' => $e->current->data, 'revision' => $e->current->revision],
            ], 409);
        } catch (SaveLimitException $e) {
            return $this->error('save_limit', $e->getMessage(), 422);
        }

        return response()->json(['revision' => $save->revision, 'updated_at' => $save->updated_at->toIso8601String()]);
    }

    /** Chế độ online: cấp vé ngắn hạn để game kết nối server realtime */
    public function multiplayerTicket(Request $request, MatchTicket $tickets): JsonResponse
    {
        if (! config('worldgame.multiplayer.enabled')) {
            return $this->error('mp_disabled', 'Chế độ online đang tạm tắt.', 503);
        }
        // Khách: session() báo login_required
        $session = $this->session($request);

        return response()->json([
            'ticket' => $tickets->issue($request->user(), $session->game),
            'url' => config('worldgame.multiplayer.url'),
        ]);
    }

    // ------------------------------------------------------------------

    /**
     * Giải mã token và đối chiếu: đúng phiên, đúng người chơi đang đăng nhập, chưa kết thúc.
     */
    private function session(Request $request, bool $allowGuest = false, bool $allowEnded = false): GameSession
    {
        $token = (string) $request->input('token', '');

        try {
            $claims = $this->tokens->decode($token);
        } catch (InvalidSessionTokenException $e) {
            throw new HttpException(401, 'invalid_token:'.$e->getMessage());
        }

        $session = GameSession::with('game')->find($claims['session_id']);
        $user = $request->user();

        if (! $session || $session->game_id !== $claims['game_id'] || $session->user_id !== $claims['user_id']) {
            throw new HttpException(401, 'invalid_token:mismatch');
        }
        if ($session->user_id !== $user?->id) {
            // Đăng nhập/đăng xuất giữa chừng => host phải tạo phiên mới
            throw new HttpException(409, 'session_user_mismatch');
        }
        if (! $session->user_id && ! $allowGuest) {
            throw new HttpException(401, 'login_required');
        }
        if ($user?->isBanned()) {
            throw new HttpException(403, 'banned');
        }
        if ($session->ended_at && ! $allowEnded) {
            throw new HttpException(410, 'session_ended');
        }

        return $session;
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return response()->json(['error' => $code, 'message' => $message], $status);
    }

    private function device(string $ua): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua) => 'tablet',
            (bool) preg_match('/Mobi|iPhone|Android/i', $ua) => 'mobile',
            default => 'desktop',
        };
    }
}
