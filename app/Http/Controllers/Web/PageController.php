<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Game;
use App\Models\Page;
use App\Services\Content\ContentRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang nội dung (sửa ở Quản trị › Trang nội dung): giới thiệu, chính sách bảo mật, điều khoản, liên hệ */
class PageController extends Controller
{
    public function privacy(ContentRepository $content): View
    {
        return $this->legal($content, 'privacy');
    }

    public function terms(ContentRepository $content): View
    {
        return $this->legal($content, 'terms');
    }

    public function about(ContentRepository $content): View
    {
        $page = Page::findKey('about');

        return view('pages.about', [
            'page' => $page,
            'body' => $this->body($content, $page),
            'stats' => [
                'games' => Game::published()->count(),
                'categories' => Category::active()->whereHas('games', fn ($q) => $q->published())->count(),
                'plays' => (int) Game::published()->sum('plays_count'),
            ],
        ]);
    }

    public function contact(ContentRepository $content): View
    {
        $page = Page::findKey('contact');

        return view('pages.contact', ['page' => $page, 'body' => $this->body($content, $page)]);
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

    private function legal(ContentRepository $content, string $key): View
    {
        $page = Page::findKey($key);

        return view('pages.legal', ['page' => $page, 'body' => $this->body($content, $page)]);
    }

    /** Nội dung Markdown (nhập ở quản trị) -> HTML; thiếu bản ngôn ngữ đang xem thì dùng bản dự phòng (fallback_locale) */
    private function body(ContentRepository $content, Page $page): string
    {
        $doc = $content->markdown('pages', $page->key, $page->body);

        return $doc ? $content->expand($doc->html) : '';
    }
}
