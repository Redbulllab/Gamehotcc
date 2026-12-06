<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\MpMatch;
use App\Models\User;
use App\Services\Multiplayer\MatchTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

/**
 * Server realtime (realtime/src/server.mjs) gửi kết quả trận online về đây.
 * Không phải API công khai: xác thực bằng chữ ký HMAC (X-MP-Timestamp, X-MP-Signature).
 */
class MultiplayerResultController extends Controller
{
    private const REASONS = ['win', 'surrender', 'left', 'draw', 'desync', 'unconfirmed', 'abandoned', 'not_ready', 'timeout'];

    public function __invoke(Request $request, MatchTicket $tickets): JsonResponse
    {
        $signed = $tickets->verifyResultSignature(
            $request->getContent(),
            (string) $request->header('X-MP-Timestamp', ''),
            (string) $request->header('X-MP-Signature', ''),
        );
        if (! $signed) {
            return response()->json(['error' => 'bad_signature'], 401);
        }

        $data = Validator::make($request->json()->all(), [
            'room' => ['required', 'uuid'],
            'gid' => ['required', 'integer'],
            'mode' => ['required', 'in:quick,private'],
            'players' => ['required', 'array', 'min:2', 'max:4'],
            'players.*' => ['required', 'integer'],
            'winner' => ['nullable', 'integer'],
            'reason' => ['required', 'in:'.implode(',', self::REASONS)],
            'turns' => ['required', 'integer', 'min:0'],
            'started_at' => ['required', 'integer'],
            'ended_at' => ['required', 'integer'],
        ])->validate();

        if (! Game::whereKey($data['gid'])->exists()) {
            return response()->json(['error' => 'unknown_game'], 422);
        }
        // Người chơi đã bị xoá => null (không chặn ghi trận)
        $existing = User::whereIn('id', $data['players'])->pluck('id')->all();
        $user = fn ($id) => $id !== null && in_array((int) $id, $existing, true) ? (int) $id : null;
        $winner = $data['winner'] !== null && in_array((int) $data['winner'], array_map('intval', $data['players']), true) ? $user($data['winner']) : null;

        $match = MpMatch::firstOrCreate(['room_id' => $data['room']], [
            'game_id' => $data['gid'],
            'mode' => $data['mode'],
            'player1_id' => $user($data['players'][0]),
            'player2_id' => $user($data['players'][1]),
            'player_count' => count($data['players']),
            'players' => array_map($user, $data['players']),
            'winner_id' => $winner,
            'reason' => $data['reason'],
            'turns' => $data['turns'],
            'duration_seconds' => max(0, $data['ended_at'] - $data['started_at']),
            'started_at' => Carbon::createFromTimestamp($data['started_at']),
            'ended_at' => Carbon::createFromTimestamp($data['ended_at']),
        ]);

        return response()->json(['ok' => true, 'id' => $match->id]);
    }
}
