<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Trang nội dung ở chân trang: giới thiệu, liên hệ, chính sách bảo mật, điều khoản (VI + EN) */
class PageController extends Controller
{
    use LogsAdminActions;

    public function index(): View
    {
        return view('admin.pages.index', ['pages' => Page::orderBy('id')->get()]);
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', ['page' => $page]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $rules = [];
        foreach (['vi', 'en'] as $locale) {
            $rules += [
                "title_$locale" => [$locale === 'vi' ? 'required' : 'nullable', 'string', 'max:200'],
                "description_$locale" => ['nullable', 'string', 'max:300'],
                "lead_$locale" => ['nullable', 'string', 'max:500'],
                "body_$locale" => ['nullable', 'string', 'max:100000'],
            ];
        }
        $data = $request->validate($rules);

        foreach (['title', 'description', 'lead', 'body'] as $field) {
            foreach (['vi', 'en'] as $locale) {
                $page->setTranslation($field, $locale, $data["{$field}_{$locale}"] ?? null);
            }
        }
        $page->save();
        $this->logAction($request, 'page.update', $page, ['key' => $page->key]);

        return back()->with('success', 'Đã lưu trang.');
    }
}
