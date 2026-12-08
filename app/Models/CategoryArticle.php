<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

/** Bài giới thiệu (Markdown) + FAQ hiện cuối trang danh mục, theo ngôn ngữ */
class CategoryArticle extends Model
{
    use HasTranslations;

    public array $translatable = ['body', 'faq'];

    protected $fillable = ['category_id', 'body', 'faq'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
