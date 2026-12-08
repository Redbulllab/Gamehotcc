<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];

    protected $fillable = ['slug', 'name', 'description', 'icon', 'icon_path', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\CatalogCache::flush());
        static::deleted(fn () => \App\Support\CatalogCache::flush());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** URL ảnh icon đã tải lên (null => dùng emoji trong cột icon) */
    public function iconUrl(): ?string
    {
        return $this->icon_path ? asset('storage/'.$this->icon_path) : null;
    }

    public function games(): BelongsToMany
    {
        return $this->belongsToMany(Game::class)->withPivot('is_primary');
    }

    /** Bài giới thiệu + FAQ (bảng riêng, chỉ trang danh mục và quản trị cần) */
    public function article(): HasOne
    {
        return $this->hasOne(CategoryArticle::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }
}
