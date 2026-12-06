<?php

namespace App\Services\AntiCheat;

use App\Models\GameSession;
use RuntimeException;

/**
 * Token phiên chơi ký HMAC-SHA256:  base64url("sid|gid|uid|exp") . "." . base64url(hmac)
 *
 * Gắn mọi lệnh SDK (điểm, thành tích, lưu) với đúng 1 phiên / 1 game / 1 người chơi,
 * không làm giả hay dùng lại cho game khác được. Không thay thế cookie đăng nhập.
 */
class SessionToken
{
    public function __construct(private readonly string $secret, private readonly int $ttlSeconds)
    {
        if (strlen($secret) < 32) {
            throw new RuntimeException('GAME_SESSION_SECRET chưa được cấu hình (cần >= 32 ký tự).');
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            (string) config('worldgame.anticheat.session_secret'),
            (int) config('worldgame.anticheat.session_ttl_hours') * 3600,
        );
    }

    public function issue(GameSession $session): string
    {
        $payload = implode('|', [$session->id, $session->game_id, $session->user_id ?? 0, now()->getTimestamp() + $this->ttlSeconds]);

        return $this->b64($payload).'.'.$this->b64($this->sign($payload));
    }

    /**
     * @return array{session_id:string, game_id:int, user_id:?int, expires_at:int}
     *
     * @throws InvalidSessionTokenException
     */
    public function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            throw new InvalidSessionTokenException('malformed');
        }

        $payload = $this->unb64($parts[0]);
        $signature = $this->unb64($parts[1]);
        if ($payload === null || $signature === null || ! hash_equals($this->sign($payload), $signature)) {
            throw new InvalidSessionTokenException('bad_signature');
        }

        $fields = explode('|', $payload);
        if (count($fields) !== 4) {
            throw new InvalidSessionTokenException('malformed');
        }
        [$sid, $gid, $uid, $exp] = $fields;

        if ((int) $exp < now()->getTimestamp()) {
            throw new InvalidSessionTokenException('expired');
        }

        return [
            'session_id' => $sid,
            'game_id' => (int) $gid,
            'user_id' => (int) $uid ?: null,
            'expires_at' => (int) $exp,
        ];
    }

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, $this->secret, true);
    }

    private function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private function unb64(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
