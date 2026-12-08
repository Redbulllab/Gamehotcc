<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Users\AvatarProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

/** Cài đặt tài khoản của người đang đăng nhập */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('pages.account.edit', ['user' => $request->user()]);
    }

    /** Game yêu thích của tôi (nút ♥ trên header) */
    public function favorites(Request $request): View
    {
        return view('pages.account.favorites', [
            'games' => $request->user()->favoriteGames()->published()->orderByDesc('favorites.created_at')->paginate(24),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'username' => ['required', 'regex:/^[a-z0-9_]{3,30}$/', Rule::unique('users', 'username')->ignore($user->id),
                'not_in:admin,root,support,moderator,worldgame'],
            'bio' => ['nullable', 'string', 'max:300'],
            'locale' => ['required', Rule::in(array_keys(config('worldgame.locales')))],
        ]);

        $user->update($data);

        return back()->with('status', __('Đã lưu hồ sơ.'));
    }

    public function updateAvatar(Request $request, AvatarProcessor $avatars): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.config('worldgame.avatar.max_kb'),
                'dimensions:max_width=6000,max_height=6000'],
        ]);
        $user = $request->user();

        try {
            $path = $avatars->store($request->file('avatar'), $user->avatar_path);
        } catch (RuntimeException) {
            return back()->withErrors(['avatar' => __('Không đọc được ảnh. Hãy thử ảnh khác.')]);
        }

        $user->forceFill(['avatar_path' => $path])->save();

        return back()->with('status', __('Đã cập nhật ảnh đại diện.'));
    }

    public function destroyAvatar(Request $request, AvatarProcessor $avatars): RedirectResponse
    {
        $user = $request->user();
        $avatars->delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        return back()->with('status', __('Đã xóa ảnh đại diện.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            // Tài khoản Google chưa có mật khẩu: được đặt mật khẩu mà không cần mật khẩu cũ
            'current_password' => $user->password ? ['required', 'current_password'] : ['nullable'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->forceFill(['password' => $request->input('password')])->save();
        // Đăng xuất các thiết bị khác
        Auth::logoutOtherDevices($request->input('password'));

        return back()->with('status', __('Đã đổi mật khẩu.'));
    }

    public function destroy(Request $request, AvatarProcessor $avatars): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'confirm_username' => ['required', Rule::in([$user->username])],
            'delete_password' => $user->password ? ['required', 'current_password'] : ['nullable'],
        ], ['confirm_username.in' => __('Tên người dùng xác nhận không khớp.')]);

        $avatars->delete($user->avatar_path);

        // Gỡ khỏi bảng xếp hạng Redis (MySQL tự xóa điểm theo cascade)
        $leaderboard = app(\App\Services\Leaderboard\LeaderboardService::class);
        foreach ($user->gameStats()->with('game')->get() as $stat) {
            if ($stat->game) {
                $leaderboard->forgetUser($stat->game, $user->id);
            }
        }

        Auth::logout();
        $user->delete(); // các bảng liên quan xóa theo khóa ngoại (cascade)
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', __('Tài khoản của bạn đã được xóa.'));
    }
}
