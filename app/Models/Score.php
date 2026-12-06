<?php

namespace App\Models;

use App\Enums\ScoreStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Score extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'game_id', 'user_id', 'game_session_id', 'score', 'status', 'flag_reason', 'session_seconds', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScoreStatus::class,
            'meta' => 'array',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GameSession::class, 'game_session_id');
    }

    public function scopeValid(Builder $q): Builder
    {
        return $q->where('status', ScoreStatus::Valid);
    }
}
