<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Nhật ký thao tác quản trị: khóa tài khoản, xóa điểm, đổi phiên bản... */
class AdminLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['admin_id', 'action', 'subject_type', 'subject_id', 'meta', 'ip'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }
}
