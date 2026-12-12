<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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
}
