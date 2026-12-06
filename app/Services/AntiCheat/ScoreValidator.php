<?php

namespace App\Services\AntiCheat;

use App\Enums\ScoreFormat;
use App\Enums\ScoreSort;
use App\Models\Game;

/**
 * Kiểm tra điểm có hợp lý không so với thời gian chơi thực (server tính).
 * Trả về null nếu hợp lệ, hoặc lý do nghi gian lận (lưu vào scores.flag_reason).
 *
 * Đây là HẠN CHẾ gian lận, không phải chặn tuyệt đối – game chạy trên máy người chơi.
 */
class ScoreValidator
{
    /** Ván quá ngắn: không ghi nhận nhưng KHÔNG coi là gian lận (người chơi thua nhanh là bình thường) */
    public function tooShort(Game $game, int $activeSeconds): bool
    {
        return $activeSeconds < $game->score_min_seconds;
    }

    public function check(Game $game, int $score, int $activeSeconds): ?string
    {
        $tolerance = (float) config('worldgame.anticheat.score_tolerance');

        if ($game->score_max !== null && $score > $game->score_max) {
            return "Điểm {$score} > tối đa {$game->score_max}";
        }

        // Game tính điểm tăng dần: không ghi điểm nhanh hơn tốc độ tối đa
        if ($game->score_sort === ScoreSort::Desc && $game->score_max_per_second) {
            $limit = (int) ceil($game->score_max_per_second * max($activeSeconds, 1) * $tolerance);
            if ($score > $limit) {
                return "Điểm {$score} vượt giới hạn {$limit} cho {$activeSeconds}s chơi";
            }
        }

        // Game đua thời gian (thấp là tốt): thời gian hoàn thành phải nằm trong thời gian thực đã chơi
        if ($game->score_format === ScoreFormat::TimeMs) {
            $maxMs = (int) (($activeSeconds + 5) * 1000 * $tolerance);
            if ($score > $maxMs) {
                return "Thời gian {$score}ms dài hơn thời gian thực đã chơi ({$activeSeconds}s)";
            }
            if ($game->score_sort === ScoreSort::Asc && $score < $game->score_min_seconds * 1000) {
                return "Thời gian {$score}ms nhanh hơn mức tối thiểu {$game->score_min_seconds}s";
            }
        }

        return null;
    }
}
