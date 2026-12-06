<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Thành tích của từng game. `key` là ID game gọi trong WG.unlockAchievement(key) */
class AchievementController extends Controller
{
    use LogsAdminActions;

    public function index(Game $game): View
    {
        return view('admin.games.achievements', ['game' => $game, 'achievements' => $game->achievements()->get()]);
    }

    public function store(Request $request, Game $game): RedirectResponse
    {
        $achievement = $game->achievements()->create($this->data($request, $game));
        $this->logAction($request, 'achievement.create', $achievement);

        return back()->with('success', "Đã thêm thành tích '{$achievement->key}'.");
    }

    public function update(Request $request, Achievement $achievement): RedirectResponse
    {
        $achievement->update($this->data($request, $achievement->game, $achievement));

        return back()->with('success', 'Đã lưu thành tích.');
    }

    public function destroy(Request $request, Achievement $achievement): RedirectResponse
    {
        $this->logAction($request, 'achievement.delete', $achievement, ['key' => $achievement->key, 'unlocked' => $achievement->unlocked_count]);
        $achievement->delete();

        return back()->with('success', 'Đã xóa thành tích.');
    }

    private function data(Request $request, Game $game, ?Achievement $achievement = null): array
    {
        $data = $request->validate([
            'key' => ['required', 'regex:/^[a-z0-9_]{2,60}$/',
                Rule::unique('achievements', 'key')->where('game_id', $game->id)->ignore($achievement?->id)],
            'name_vi' => ['required', 'string', 'max:80'],
            'name_en' => ['nullable', 'string', 'max:80'],
            'description_vi' => ['nullable', 'string', 'max:200'],
            'description_en' => ['nullable', 'string', 'max:200'],
            'xp_reward' => ['required', 'integer', 'between:0,1000'],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
        ], ['key.regex' => 'Key chỉ gồm chữ thường không dấu, số và dấu gạch dưới.']);

        return [
            'key' => $data['key'],
            'name' => array_filter(['vi' => $data['name_vi'], 'en' => $data['name_en'] ?? null]),
            'description' => array_filter(['vi' => $data['description_vi'] ?? null, 'en' => $data['description_en'] ?? null]) ?: null,
            'xp_reward' => (int) $data['xp_reward'],
            'is_secret' => $request->boolean('is_secret'),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
