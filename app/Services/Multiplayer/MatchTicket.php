<?php

namespace App\Services\Multiplayer;

use App\Models\Game;
use App\Models\User;
use RuntimeException;

/**
 * Vé vào server realtime (chế độ online):  base64url(json) . "." . base64url(hmac_sha256(json))
 * Server realtime (realtime/src/ticket.mjs) kiểm tra bằng cùng bí mật => biết chắc người chơi là ai,
 * game nào, không cần gọi ngược về Laravel.
 */
class MatchTicket
{
    public function __construct(private readonly string $secret, private readonly int $ttlSeconds) {}

    public static function fromConfig(): self
    {
        return new self((string) config('worldgame.multiplayer.secret'), (int) config('worldgame.multiplayer.ticket_ttl'));
    }

    public function issue(User $user, Game $game): string
    {
        $this->ensureSecret();
        $json = json_encode([
            'uid' => $user->id,
            'name' => $user->name,
            'avatar' => $user->avatarUrl(),
            'gid' => $game->id,
            'exp' => now()->getTimestamp() + $this->ttlSeconds,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $this->b64($json).'.'.$this->b64(hash_hmac('sha256', $json, $this->secret, true));
    }

    /** Chữ ký kết quả trận do server realtime gửi về: hex(hmac_sha256("<timestamp>.<body>")) */
    public function verifyResultSignature(string $body, string $timestamp, string $signature): bool
    {
        $this->ensureSecret();
        if (! ctype_digit($timestamp) || abs(now()->getTimestamp() - (int) $timestamp) > (int) config('worldgame.multiplayer.result_max_skew')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp.'.'.$body, $this->secret), $signature);
    }

    private function ensureSecret(): void
    {
        if (strlen($this->secret) < 32) {
            throw new RuntimeException('Chưa cấu hình MP_SECRET / GAME_SESSION_SECRET cho chế độ online.');
        }
    }

    private function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
