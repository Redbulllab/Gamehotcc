<?php

namespace App\Http\Controllers\Web;

use App\Enums\ReportType;
use App\Http\Controllers\Api\PlayController;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\GameReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Người chơi (kể cả khách) báo lỗi game – xem ở Quản trị > Báo lỗi */
class ReportController extends Controller
{
    public function store(Request $request, Game $game): JsonResponse
    {
        abort_unless($game->current_version_id || $game->embed_url, 404);

        $data = $request->validate([
            'type' => ['required', Rule::enum(ReportType::class)],
            'message' => ['nullable', 'string', 'max:2000'],
            'client' => ['nullable', 'array'],
            'client.screen' => ['nullable', 'string', 'max:30'],
            'client.viewport' => ['nullable', 'string', 'max:30'],
            'client.webgl' => ['nullable', 'boolean'],
            'client.touch' => ['nullable', 'boolean'],
            'client.lang' => ['nullable', 'string', 'max:20'],
        ]);

        $guestId = $request->cookie(PlayController::GUEST_COOKIE);

        GameReport::create([
            'game_id' => $game->id,
            'game_version_id' => $game->current_version_id,
            'user_id' => $request->user()?->id,
            'guest_id' => Str::isUuid((string) $guestId) ? $guestId : null,
            'type' => $data['type'],
            'message' => $data['message'] ?? null,
            'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
            'client_info' => $data['client'] ?? null,
            'status' => 'open',
        ]);

        return response()->json(['message' => __('Cảm ơn bạn đã báo lỗi! Chúng tôi sẽ kiểm tra sớm.')]);
    }
}
