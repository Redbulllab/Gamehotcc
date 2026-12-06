<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Một lần mở game. Khóa chính ULID để dùng công khai trong token SDK. */
class GameSession extends Model
{
    use HasUlids;

    protected $fillable = [
        'game_id', 'game_version_id', 'user_id', 'guest_id',
        'started_at', 'last_heartbeat_at', 'ended_at', 'active_seconds',
        'ip', 'device', 'country', 'is_flagged', 'xp_awarded',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_heartbeat_at' => 'datetime',
            'ended_at' => 'datetime',
            'is_flagged' => 'boolean',
            'xp_awarded' => 'boolean',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(GameVersion::class, 'game_version_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }
}
