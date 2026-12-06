<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'google_id', 'avatar_path', 'bio', 'locale',
    ];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'banned_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_daily_xp_on' => 'date',
        ];
    }

    // ---- Quan hệ ----

    public function favoriteGames(): BelongsToMany
    {
        return $this->belongsToMany(Game::class, 'favorites')->withPivot('created_at');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class);
    }

    public function gameSessions(): HasMany
    {
        return $this->hasMany(GameSession::class);
    }

    public function gameSaves(): HasMany
    {
        return $this->hasMany(GameSave::class);
    }

    public function gameStats(): HasMany
    {
        return $this->hasMany(UserGameStat::class);
    }

    public function achievements(): BelongsToMany
    {
        return $this->belongsToMany(Achievement::class, 'user_achievements')
            ->withPivot('unlocked_at', 'game_session_id');
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withPivot('awarded_at');
    }

    public function xpTransactions(): HasMany
    {
        return $this->hasMany(XpTransaction::class);
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    // Email gửi qua queue (cần `php artisan queue:work`), giữ nguyên ngôn ngữ người dùng đang xem
    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new \App\Notifications\QueuedVerifyEmail)->locale(app()->getLocale()));
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify((new \App\Notifications\QueuedResetPassword($token))->locale(app()->getLocale()));
    }

    public function profileUrl(): string
    {
        return route('profile.show', $this);
    }

    /** Sinh username duy nhất từ tên/email: "Nguyễn Văn An" => "nguyen_van_an", trùng thì thêm số */
    public static function generateUsername(string $source): string
    {
        $base = Str::of(Str::ascii($source))->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->limit(20, '')->value();
        if (strlen($base) < 3) {
            $base = 'player_'.$base;
        }

        $candidate = $base;
        while (static::where('username', $candidate)->exists()) {
            $candidate = $base.'_'.random_int(100, 99999);
        }

        return $candidate;
    }

    // ---- Trạng thái ----

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function avatarUrl(): string
    {
        if (! $this->avatar_path) {
            return 'https://www.gravatar.com/avatar/'.md5(strtolower($this->email)).'?d=identicon&s=128';
        }

        return Str::startsWith($this->avatar_path, ['http://', 'https://'])
            ? $this->avatar_path
            : Storage::disk('public')->url($this->avatar_path);
    }

    // ---- Cấp độ: xp cần để đạt level n (n>=2) = base * (n-1)^exponent cộng dồn ----

    public static function xpForLevel(int $level): int
    {
        $base = config('worldgame.xp.level_base');
        $exp = config('worldgame.xp.level_exponent');

        return (int) round($base * (($level - 1) ** $exp));
    }

    public static function levelForXp(int $xp): int
    {
        $level = 1;
        while (self::xpForLevel($level + 1) <= $xp) {
            $level++;
        }

        return $level;
    }

    /** Phần trăm tiến tới level kế tiếp (0..100) */
    public function levelProgress(): int
    {
        $from = self::xpForLevel($this->level);
        $to = self::xpForLevel($this->level + 1);

        return (int) floor(($this->xp - $from) / max(1, $to - $from) * 100);
    }
}
