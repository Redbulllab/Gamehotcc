<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tổng hợp theo cặp (người chơi, game): lịch sử chơi, điểm cao nhất */
class UserGameStat extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'game_id', 'plays_count', 'total_seconds', 'best_score', 'first_played_at', 'last_played_at',
    ];

    protected function casts(): array
    {
        return [
            'first_played_at' => 'datetime',
            'last_played_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
