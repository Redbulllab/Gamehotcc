<?php

namespace App\Models;

use App\Enums\GameStatus;
use App\Enums\Orientation;
use App\Enums\ScoreFormat;
use App\Enums\ScoreSort;
use App\Jobs\SubmitToIndexNow;
use App\Services\Seo\IndexNow;
use App\Support\CatalogCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Game extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    public array $translatable = ['name', 'description', 'instructions', 'meta_title', 'meta_description'];

    protected $fillable = [
        'slug', 'name', 'description', 'instructions', 'meta_title', 'meta_description',
        'thumbnail_path', 'video_url', 'embed_url',
        'is_mobile_friendly', 'orientation', 'aspect_width', 'aspect_height',
        'status', 'is_featured', 'published_at',
        'leaderboard_enabled', 'score_sort', 'score_format',
        'score_max', 'score_max_per_second', 'score_min_seconds',
    ];

    protected function casts(): array
    {
        return [
            'status' => GameStatus::class,
            'orientation' => Orientation::class,
            'score_sort' => ScoreSort::class,
            'score_format' => ScoreFormat::class,
            'is_mobile_friendly' => 'boolean',
            'is_featured' => 'boolean',
            'leaderboard_enabled' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Giữ cột search_text đồng bộ để FULLTEXT tìm được cả tên tiếng Việt và tiếng Anh
        // Kèm bản không dấu (Str::ascii) để gõ "ran san moi" vẫn ra "Rắn săn mồi"
        static::saving(function (Game $game) {
            // values(): bỏ key 'vi'/'en' để merge() nối thêm thay vì ghi đè
            $names = collect($game->getTranslations('name'))->filter()->values();
            $game->search_text = $names
                ->merge($names->map(fn ($n) => Str::ascii($n)))
                ->merge(array_values($game->getTranslations('description')))
                ->push(str_replace('-', ' ', $game->slug))
                ->filter()
                ->map(fn ($t) => strip_tags($t))
                ->unique()
                ->implode(' ');
        });

        static::saved(fn () => CatalogCache::flush());
        static::deleted(fn () => CatalogCache::flush());

        // IndexNow: xuất bản / sửa nội dung hiển thị / gỡ game => báo Bing, Yandex… (không gửi khi chỉ đổi lượt chơi, điểm…)
        static::saved(function (Game $game) {
            $indexNow = app(IndexNow::class);
            if (! $indexNow->enabled()) {
                return;
            }
            $published = $game->status === GameStatus::Published;
            $wasPublished = $game->getOriginal('status') === GameStatus::Published;
            $relevant = $game->wasRecentlyCreated || $game->wasChanged([
                'status', 'slug', 'name', 'description', 'instructions', 'meta_title', 'meta_description',
                'thumbnail_path', 'preview_video_path', 'current_version_id', 'embed_url', 'published_at',
            ]);
            if ($relevant && ($published || $wasPublished)) {
                SubmitToIndexNow::dispatch($indexNow->urlsForGame($game))->afterCommit()->delay(now()->addSeconds(30));
            }
        });
    }

    public function thumbnailUrl(): ?string
    {
        if (! $this->thumbnail_path) {
            return null;
        }

        return Str::startsWith($this->thumbnail_path, ['http://', 'https://'])
            ? $this->thumbnail_path
            : Storage::disk('public')->url($this->thumbnail_path);
    }

    /** Video xem trước (khi rê chuột vào thẻ game) */
    public function previewVideoUrl(): ?string
    {
        return $this->preview_video_path ? Storage::disk('public')->url($this->preview_video_path) : null;
    }

    public function url(?string $locale = null): string
    {
        return lroute('games.show', $this, $locale);
    }

    /** Game nằm trên điện thoại cảm ứng mà phải xoay ngang */
    public function needsLandscape(): bool
    {
        return $this->orientation === Orientation::Landscape;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // ---- Quan hệ ----

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class)->withPivot('is_primary');
    }

    public function primaryCategory(): ?Category
    {
        return $this->categories->firstWhere('pivot.is_primary', true) ?? $this->categories->first();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(GameVersion::class)->orderByDesc('version_number');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(GameVersion::class, 'current_version_id');
    }

    public function screenshots(): HasMany
    {
        return $this->hasMany(GameScreenshot::class)->orderBy('sort_order');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class)->orderBy('sort_order');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'favorites')->withPivot('created_at');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(GameReport::class);
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(GameDailyStat::class);
    }

    // ---- Scope ----

    /** Game hiển thị công khai: đã xuất bản và có phiên bản chạy được */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', GameStatus::Published)
            ->where(fn (Builder $query) => $query->whereNotNull('current_version_id')->orWhereNotNull('embed_url'))
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $q): Builder
    {
        return $q->where('is_featured', true);
    }

    // ---- Tiện ích ----

    public function averageRating(): float
    {
        return $this->rating_count ? round($this->rating_sum / $this->rating_count, 1) : 0.0;
    }

    /** Hiển thị điểm: số có phân cách hàng nghìn, hoặc thời gian m:ss.mmm */
    public function formatScore(int|string $score): string
    {
        $score = (int) $score;

        if ($this->score_format === ScoreFormat::TimeMs) {
            $minutes = intdiv($score, 60000);
            $seconds = intdiv($score % 60000, 1000);

            return sprintf('%d:%02d.%03d', $minutes, $seconds, $score % 1000);
        }

        return number_format($score, 0, ',', '.');
    }

    public function isPlayable(): bool
    {
        return $this->status === GameStatus::Published && ($this->current_version_id !== null || filled($this->embed_url));
    }
}
