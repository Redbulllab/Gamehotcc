<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một trận online (1v1 hoặc 3–4 người) đã kết thúc (ghi bởi server realtime) */
class MpMatch extends Model
{
    protected $fillable = [
        'room_id', 'game_id', 'mode', 'player_count', 'player1_id', 'player2_id', 'players', 'winner_id',
        'reason', 'turns', 'duration_seconds', 'started_at', 'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'players' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }
}
