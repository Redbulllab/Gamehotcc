<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

class Tag extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    /** Tag có ít game hơn số này: trang mỏng => noindex, không đưa vào sitemap */
    public const MIN_INDEXABLE_GAMES = 3;

    protected $fillable = ['slug', 'name'];

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\CatalogCache::flush());
        static::deleted(fn () => \App\Support\CatalogCache::flush());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function games(): BelongsToMany
    {
        return $this->belongsToMany(Game::class);
    }
}
