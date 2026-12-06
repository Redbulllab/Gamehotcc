<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\LogsAdminActions;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Danh mục & tag (cùng một trang) */
class CatalogController extends Controller
{
    use LogsAdminActions;

    public function index(): View
    {
        return view('admin.catalog.index', [
            'categories' => Category::withCount('games')->orderBy('sort_order')->get(),
            'tags' => Tag::withCount('games')->orderBy('slug')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $category = Category::create($this->categoryData($request));
        $this->logAction($request, 'category.create', $category);

        return back()->with('success', 'Đã thêm danh mục.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->categoryData($request, $category));
        $this->logAction($request, 'category.update', $category);

        return back()->with('success', 'Đã lưu danh mục.');
    }

    public function destroyCategory(Request $request, Category $category): RedirectResponse
    {
        $this->logAction($request, 'category.delete', $category, ['slug' => $category->slug]);
        $category->delete();

        return back()->with('success', 'Đã xóa danh mục.');
    }

    public function storeTag(Request $request): RedirectResponse
    {
        $tag = Tag::create($this->tagData($request));
        $this->logAction($request, 'tag.create', $tag);

        return back()->with('success', 'Đã thêm tag.');
    }

    public function updateTag(Request $request, Tag $tag): RedirectResponse
    {
        $tag->update($this->tagData($request, $tag));

        return back()->with('success', 'Đã lưu tag.');
    }

    public function destroyTag(Request $request, Tag $tag): RedirectResponse
    {
        $this->logAction($request, 'tag.delete', $tag, ['slug' => $tag->slug]);
        $tag->delete();

        return back()->with('success', 'Đã xóa tag.');
    }

    private function categoryData(Request $request, ?Category $category = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name_vi'))]);
        $data = $request->validate([
            'name_vi' => ['required', 'string', 'max:60'],
            'name_en' => ['nullable', 'string', 'max:60'],
            'description_vi' => ['nullable', 'string', 'max:300'],
            'description_en' => ['nullable', 'string', 'max:300'],
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:80', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'icon' => ['nullable', 'string', 'max:20'],
            'sort_order' => ['nullable', 'integer', 'between:0,999'],
        ]);

        return [
            'slug' => $data['slug'],
            'name' => array_filter(['vi' => $data['name_vi'], 'en' => $data['name_en'] ?? null]),
            'description' => array_filter(['vi' => $data['description_vi'] ?? null, 'en' => $data['description_en'] ?? null]) ?: null,
            'icon' => $data['icon'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function tagData(Request $request, ?Tag $tag = null): array
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('name_vi'))]);
        $data = $request->validate([
            'name_vi' => ['required', 'string', 'max:40'],
            'name_en' => ['nullable', 'string', 'max:40'],
            'slug' => ['required', 'regex:/^[a-z0-9-]+$/', 'max:80', Rule::unique('tags', 'slug')->ignore($tag?->id)],
        ]);

        return ['slug' => $data['slug'], 'name' => array_filter(['vi' => $data['name_vi'], 'en' => $data['name_en'] ?? null])];
    }
}
