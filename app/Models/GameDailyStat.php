<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameDailyStat extends Model
{
    protected $fillable = [
        'game_id', 'date', 'plays', 'unique_players', 'new_players', 'returning_players',
        'total_seconds', 'avg_seconds', 'retention_d1', 'retention_d7',
    ];

    protected function casts(): array
    {
        return [
            // Lưu chuỗi Y-m-d (không cast 'date': Eloquent sẽ lưu kèm giờ, so sánh theo ngày bị lệch trên SQLite)
            'retention_d1' => 'decimal:2',
            'retention_d7' => 'decimal:2',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
