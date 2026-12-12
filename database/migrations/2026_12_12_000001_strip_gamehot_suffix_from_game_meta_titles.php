<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Game nhập hàng loạt có meta_title "{Tên} | GameHot" => title trang thành "{Tên} | GameHot · gamehotcc".
 * Bỏ hậu tố; còn lại đúng tên game thì để trống để dùng mẫu mặc định ":name – Chơi miễn phí".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('games')->whereNotNull('meta_title')->where('meta_title', 'like', '%GameHot%')->orderBy('id')
            ->each(function (object $game) {
                $titles = (array) json_decode($game->meta_title, true);
                $names = (array) json_decode((string) $game->name, true);
                $clean = [];
                foreach ($titles as $locale => $title) {
                    $title = trim(preg_replace('/\s*[|\-–·]\s*GameHot\s*$/iu', '', (string) $title));
                    if ($title !== '' && $title !== trim((string) ($names[$locale] ?? ''))) {
                        $clean[$locale] = $title;
                    }
                }
                DB::table('games')->where('id', $game->id)
                    ->update(['meta_title' => $clean ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null]);
            });
    }
};
