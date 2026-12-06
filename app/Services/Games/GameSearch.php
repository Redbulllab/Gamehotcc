<?php

namespace App\Services\Games;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tìm kiếm game trên cột search_text.
 *  - MySQL: FULLTEXT boolean mode, mỗi từ >= 3 ký tự thành "+tu*" (tìm theo tiền tố)
 *  - Từ ngắn / SQLite (test): LIKE
 * Truy vấn được chuẩn hóa thêm bản không dấu để khớp search_text.
 */
class GameSearch
{
    public const MIN_FULLTEXT_LENGTH = 3; // innodb_ft_min_token_size mặc định

    public function apply(Builder $query, string $term): Builder
    {
        $term = $this->clean($term);
        if ($term === '') {
            return $query->whereRaw('1 = 0');
        }

        $words = collect(preg_split('/\s+/u', $term))
            ->filter(fn ($w) => mb_strlen($w) >= self::MIN_FULLTEXT_LENGTH)
            ->values();

        if (DB::connection($query->getModel()->getConnectionName())->getDriverName() === 'mysql' && $words->isNotEmpty()) {
            $boolean = $words->map(fn ($w) => '+'.$w.'*')->implode(' ');

            return $query
                ->whereRaw('MATCH(search_text) AGAINST (? IN BOOLEAN MODE)', [$boolean])
                ->orderByRaw('MATCH(search_text) AGAINST (? IN BOOLEAN MODE) DESC', [$boolean]);
        }

        // LIKE: khớp cả bản có dấu lẫn không dấu
        $variants = array_unique([$term, Str::ascii($term)]);

        return $query->where(function (Builder $q) use ($variants) {
            foreach ($variants as $v) {
                $q->orWhere('search_text', 'like', '%'.addcslashes($v, '%_\\').'%');
            }
        });
    }

    /** Bỏ ký tự toán tử FULLTEXT (+ - < > ( ) ~ * " @) và khoảng trắng thừa */
    public function clean(string $term): string
    {
        $term = preg_replace('/[+\-<>()~*"@]+/u', ' ', $term);

        return trim(preg_replace('/\s+/u', ' ', mb_substr($term, 0, 100)));
    }
}
