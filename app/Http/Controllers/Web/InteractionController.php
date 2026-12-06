<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Rating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Yêu thích & đánh giá (gọi bằng fetch từ trang chơi game) */
class InteractionController extends Controller
{
    public function toggleFavorite(Request $request, Game $game): JsonResponse
    {
        abort_unless($game->isPlayable(), 404);
        $user = $request->user();

        $favorite = DB::transaction(function () use ($user, $game) {
            $deleted = DB::table('favorites')->where(['user_id' => $user->id, 'game_id' => $game->id])->delete();
            if ($deleted) {
                Game::whereKey($game->id)->where('favorites_count', '>', 0)->decrement('favorites_count');

                return false;
            }
            DB::table('favorites')->insert(['user_id' => $user->id, 'game_id' => $game->id, 'created_at' => now()]);
            Game::whereKey($game->id)->increment('favorites_count');

            return true;
        });

        return response()->json([
            'favorite' => $favorite,
            'count' => (int) Game::whereKey($game->id)->value('favorites_count'),
        ]);
    }

    public function rate(Request $request, Game $game): JsonResponse
    {
        abort_unless($game->isPlayable(), 404);
        $stars = (int) $request->validate(['stars' => ['required', 'integer', 'between:1,5']])['stars'];
        $user = $request->user();

        DB::transaction(function () use ($user, $game, $stars) {
            $existing = Rating::where('user_id', $user->id)->where('game_id', $game->id)->lockForUpdate()->first();

            if ($existing) {
                Game::whereKey($game->id)->update(['rating_sum' => DB::raw('rating_sum + '.($stars - $existing->stars))]);
                $existing->update(['stars' => $stars]);
            } else {
                Rating::create(['user_id' => $user->id, 'game_id' => $game->id, 'stars' => $stars]);
                Game::whereKey($game->id)->update([
                    'rating_sum' => DB::raw("rating_sum + {$stars}"),
                    'rating_count' => DB::raw('rating_count + 1'),
                ]);
            }
        });

        $game->refresh();

        return response()->json([
            'stars' => $stars,
            'average' => $game->averageRating(),
            'count' => $game->rating_count,
        ]);
    }
}
