<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserGameStat;
use Illuminate\View\View;

/** Hồ sơ công khai: /u/{username} */
class ProfileController extends Controller
{
    public function show(User $user): View
    {
        abort_if($user->isBanned(), 404);

        $recent = UserGameStat::where('user_id', $user->id)
            ->whereHas('game', fn ($q) => $q->published())
            ->with('game')
            ->orderByDesc('last_played_at')
            ->limit(12)
            ->get();

        return view('pages.profile.show', [
            'user' => $user,
            'badges' => $user->badges()->orderBy('user_badges.awarded_at')->get(),
            'favorites' => $user->favoriteGames()->published()->orderByDesc('favorites.created_at')->limit(12)->get(),
            'recent' => $recent,
            'stats' => array_map('intval', (array) $user->gameStats()->toBase()
                ->selectRaw('COUNT(*) AS games, COALESCE(SUM(plays_count), 0) AS plays, COALESCE(SUM(total_seconds), 0) AS seconds')
                ->first()),
        ]);
    }
}
