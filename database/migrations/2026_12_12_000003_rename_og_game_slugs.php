<?php

use App\Support\CatalogCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Game nhập hàng loạt có slug "og-…" (og-crowd-rush-3d) hoặc mã máy (og-d8nhoopvo8bs73bivshg-sv).
 * Bỏ tiền tố "og-"; slug mã máy => slug theo tên game. Slug cũ ghi vào game_slug_redirects (301).
 */
return new class extends Migration
{
    public function up(): void
    {
        $games = DB::table('games')->orderBy('id')->get(['id', 'slug', 'name', 'search_text']);
        $taken = array_flip($games->pluck('slug')->all());

        foreach ($games as $game) {
            if (! str_starts_with($game->slug, 'og-')) {
                continue;
            }
            if (preg_match('/^og-(?=[a-z]*\d)[a-z0-9]{16,}(-sv)?$/', $game->slug)) {
                $names = (array) json_decode((string) $game->name, true);
                $base = Str::slug((string) (($names['en'] ?? '') ?: ($names['vi'] ?? '')));
            } else {
                $base = substr($game->slug, 3);
            }
            $base = trim(substr($base, 0, 110), '-');
            if ($base === '') {
                continue;
            }
            $slug = $base;
            for ($i = 2; isset($taken[$slug]); $i++) {
                $slug = "{$base}-{$i}";
            }
            $taken[$slug] = true;

            DB::table('games')->where('id', $game->id)->update([
                'slug' => $slug,
                'search_text' => str_replace(str_replace('-', ' ', $game->slug), str_replace('-', ' ', $slug), (string) $game->search_text),
            ]);
            DB::table('game_slug_redirects')->insert(['old_slug' => $game->slug, 'game_id' => $game->id]);
        }

        CatalogCache::flush();
    }
};
