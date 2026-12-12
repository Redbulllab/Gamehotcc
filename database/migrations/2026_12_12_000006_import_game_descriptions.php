<?php

use App\Support\CatalogCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nội dung trang game (mô tả, hướng dẫn, mô tả SEO – EN + VI) cho các game nhập hàng loạt,
 * soạn từ mã nguồn từng game: database/content/game-descriptions.json, khóa = thư mục game (slug cũ "og-<thư mục>").
 */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('content/game-descriptions.json');
        if (! is_file($file)) {
            return;
        }
        foreach (json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR) as $folder => $content) {
            $id = DB::table('game_slug_redirects')->where('old_slug', "og-{$folder}")->value('game_id')
                ?? DB::table('games')->where('slug', $folder)->value('id');
            $game = $id ? DB::table('games')->where('id', $id)->first(['description', 'instructions', 'meta_description']) : null;
            if (! $game) {
                continue;
            }
            $update = [];
            foreach (['description', 'instructions', 'meta_description'] as $field) {
                $texts = (array) json_decode((string) $game->$field, true);
                foreach (['en', 'vi'] as $locale) {
                    if (filled($content[$locale][$field] ?? null)) {
                        $texts[$locale] = $content[$locale][$field];
                    }
                }
                $update[$field] = json_encode($texts, JSON_UNESCAPED_UNICODE);
            }
            DB::table('games')->where('id', $id)->update($update);
        }
        CatalogCache::flush();
    }
};
