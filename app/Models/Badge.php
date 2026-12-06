<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Translatable\HasTranslations;

/** Huy hiệu toàn site, trao tự động theo tiêu chí trong `criteria` */
class Badge extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];

    protected $fillable = ['key', 'name', 'description', 'icon_path', 'criteria', 'sort_order'];

    protected function casts(): array
    {
        return ['criteria' => 'array'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_badges')->withPivot('awarded_at');
    }
}
