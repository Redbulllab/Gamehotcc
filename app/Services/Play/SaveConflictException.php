<?php

namespace App\Services\Play;

use App\Models\GameSave;
use RuntimeException;

/** Bản lưu trên server mới hơn bản client dựa vào (ví dụ chơi ở 2 tab) */
class SaveConflictException extends RuntimeException
{
    public function __construct(public readonly GameSave $current)
    {
        parent::__construct('save_conflict');
    }
}
