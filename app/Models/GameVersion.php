<?php

namespace App\Models;

use App\Enums\VersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GameVersion extends Model
{
    protected $fillable = [
        'game_id', 'version_number', 'label', 'changelog', 'status', 'error_message',
        'disk', 'path', 'entry_file', 'file_count', 'size_bytes', 'zip_sha256',
        'uploaded_by', 'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => VersionStatus::class,
            'activated_at' => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isReady(): bool
    {
        return $this->status === VersionStatus::Ready;
    }

    /**
     * URL tuyệt đối của file khởi chạy, trên tên miền phụ game.
     * Thư mục phiên bản là bất biến => CDN/trình duyệt cache vĩnh viễn được.
     */
    public function entryUrl(): string
    {
        return Storage::disk($this->disk)->url($this->path.'/'.$this->entry_file);
    }
}
