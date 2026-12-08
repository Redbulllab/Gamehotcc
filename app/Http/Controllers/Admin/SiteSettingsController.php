<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Localization;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SiteSettingsController extends Controller
{
    public function edit(Request $request)
    {
        $tab = $request->query('tab', 'vi');
        abort_unless(in_array($tab, ['vi', 'en', 'general'], true), 404);

        return view('admin.settings', ['tab' => $tab, 'settings' => SiteSettings::current()]);
    }

    public function update(Request $request)
    {
        $rules = [
            'hide_from_search' => 'sometimes|boolean',
            'header' => 'nullable|string|max:32000',
            'footer' => 'nullable|string|max:32000',
        ];
        foreach (Localization::locales() as $locale) {
            $rules["title_$locale"] = 'nullable|string|max:250';
            $rules["description_$locale"] = 'nullable|string|max:500';
            $rules["home_heading_$locale"] = 'nullable|string|max:200';
            $rules["home_intro_$locale"] = 'nullable|string|max:3000';
        }
        $images = ['logo', 'favicon', 'share_image'];
        foreach ($images as $field) {
            $rules[$field] = 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048';
            $rules["remove_$field"] = 'sometimes|boolean';
        }
        $validated = $request->validate($rules);
        $values = collect($validated)->only(array_diff(array_keys($rules), $images, array_map(fn ($f) => "remove_$f", $images)))->all();
        $uploads = [];
        try {
            foreach ($images as $field) {
                if ($file = $request->file($field)) {
                    $path = $file->store('branding', 'public');
                    throw_unless($path, new \RuntimeException('Không lưu được ảnh.'));
                    $uploads[] = $path;
                    $values[$field] = $path;
                } elseif ($request->boolean("remove_$field")) {
                    $values[$field] = null;
                }
            }
            $obsolete = DB::transaction(function () use ($values, $images) {
                $row = DB::table('site_settings')->where('id', 1);
                $old = json_decode($row->lockForUpdate()->value('settings'), true, 512, JSON_THROW_ON_ERROR);
                $new = array_replace($old, $values);
                $row->update(['settings' => json_encode($new, JSON_THROW_ON_ERROR)]);
                return array_diff(array_filter(array_intersect_key($old, array_flip($images))), $new);
            });
        } catch (\Throwable $error) {
            Storage::disk('public')->delete($uploads);
            throw $error;
        }
        Storage::disk('public')->delete(array_values($obsolete));

        return back()->with('success', 'Đã lưu cấu hình website.');
    }
}
