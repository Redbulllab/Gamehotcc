<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Game;
use App\Services\Content\ContentRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang tĩnh: giới thiệu, chính sách bảo mật, điều khoản, liên hệ */
class PageController extends Controller
{
    public function privacy(): View
    {
        return $this->legal('privacy');
    }

    public function terms(): View
    {
        return $this->legal('terms');
    }

    /** Giới thiệu (nội dung: resources/content/pages/about.<locale>.md) */
    public function about(ContentRepository $content): View
    {
        $page = $content->page('about');
        abort_unless($page, 404);

        return view('pages.about', [
            'page' => $page,
            'body' => $content->expand($page->html),
            'stats' => [
                'games' => Game::published()->count(),
                'categories' => Category::active()->whereHas('games', fn ($q) => $q->published())->count(),
                'plays' => (int) Game::published()->sum('plays_count'),
            ],
        ]);
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function sendContact(Request $request): RedirectResponse
    {
        // Bẫy bot: trường ẩn "website" phải để trống
        if (filled($request->input('website'))) {
            return back()->with('status', __('Cảm ơn bạn! Chúng tôi sẽ phản hồi sớm.'));
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        ContactMessage::create($data + ['user_id' => $request->user()?->id, 'ip' => $request->ip()]);

        return back()->with('status', __('Cảm ơn bạn! Chúng tôi sẽ phản hồi sớm.'));
    }

    private function legal(string $page): View
    {
        $locale = app()->getLocale();
        $view = view()->exists("pages.legal.{$page}-{$locale}") ? "pages.legal.{$page}-{$locale}" : "pages.legal.{$page}-vi";

        return view($view, ['legal' => config('worldgame.legal')]);
    }
}
