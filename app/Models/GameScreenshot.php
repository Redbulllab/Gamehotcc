<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GameScreenshot extends Model
{
    protected $fillable = ['game_id', 'path', 'sort_order'];

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
