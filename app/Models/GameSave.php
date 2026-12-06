<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tiến trình game theo tài khoản (khách lưu trên localStorage của trình duyệt) */
class GameSave extends Model
{
    protected $fillable = ['user_id', 'game_id', 'slot', 'data', 'revision'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}
