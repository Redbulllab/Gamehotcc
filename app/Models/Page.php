<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/** Trang nội dung ở chân trang (about, contact, privacy, terms); body là Markdown */
class Page extends Model
{
    use HasTranslations;

    /** key (cũng là tên route công khai) => tên hiển thị ở quản trị */
    public const KEYS = ['about' => 'Giới thiệu', 'contact' => 'Liên hệ', 'privacy' => 'Chính sách bảo mật', 'terms' => 'Điều khoản sử dụng'];

    public array $translatable = ['title', 'description', 'lead', 'body'];

    protected $fillable = ['key', 'title', 'description', 'lead', 'body'];

    public static function findKey(string $key): self
    {
        return static::where('key', $key)->firstOrFail();
    }
}
