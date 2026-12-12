<?php

namespace App\Services\Progression;

use App\Models\GameSession;
use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Cộng XP + ghi sổ cái + tính lại cấp độ (nguyên tử) */
class XpService
{
    /** @return array{xp:int, level:int, level_up:bool} */
    public function award(User $user, int $amount, string $reason, ?Model $source = null): array
    {
        if ($amount <= 0) {
            return ['xp' => $user->xp, 'level' => $user->level, 'level_up' => false];
        }

        $result = DB::transaction(function () use ($user, $amount, $reason, $source) {
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            $oldLevel = $locked->level;
            $xp = $locked->xp + $amount;
            $level = User::levelForXp($xp);

            $locked->forceFill(['xp' => $xp, 'level' => $level])->saveQuietly();
            XpTransaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'reason' => $reason,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
            ]);

            $user->forceFill(['xp' => $xp, 'level' => $level]);

            return ['xp' => $xp, 'level' => $level, 'level_up' => $level > $oldLevel];
        });

        // Lên cấp => có thể đạt huy hiệu cấp độ
        if ($result['level_up']) {
            $result['badges'] = app(BadgeService::class)->evaluate($user, ['level'])->map(fn ($b) => $b->name)->all();
        }

        return $result;
    }

    /** XP cho 1 phiên chơi đủ lâu, có trần mỗi ngày */
    public function awardForPlay(GameSession $session): ?array
    {
        // Đánh dấu nguyên tử: 2 heartbeat đến cùng lúc thì chỉ 1 cái được cộng XP
        if (! $session->user_id || ! GameSession::whereKey($session->id)->where('xp_awarded', false)->update(['xp_awarded' => true])) {
            return null;
        }
        $session->xp_awarded = true;

        $user = $session->user;
        $cap = (int) config('worldgame.xp.per_play_daily_cap');
        $today = (int) XpTransaction::where('user_id', $user->id)->where('reason', 'play')
            ->where('created_at', '>=', today())->sum('amount');
        $amount = min((int) config('worldgame.xp.per_play'), max(0, $cap - $today));

        return $amount > 0 ? $this->award($user, $amount, 'play', $session) : null;
    }
}
