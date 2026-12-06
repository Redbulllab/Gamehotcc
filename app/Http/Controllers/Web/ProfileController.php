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
            'stats' => [
                'games' => UserGameStat::where('user_id', $user->id)->count(),
                'plays' => (int) UserGameStat::where('user_id', $user->id)->sum('plays_count'),
                'seconds' => (int) UserGameStat::where('user_id', $user->id)->sum('total_seconds'),
                'achievements' => $user->achievements()->count(),
            ],
        ]);
    }
}
