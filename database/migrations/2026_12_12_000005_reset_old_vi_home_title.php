<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Title tiếng Việt đã lưu còn tên cũ "Gamehot - …" => bỏ để dùng mặc định trong lang/vi/website.php
 * (":name – Chơi game miễn phí trên trình duyệt", cùng khuôn với bản tiếng Anh). Giá trị khác thì giữ nguyên.
 */
return new class extends Migration
{
    public function up(): void
    {
        $settings = json_decode((string) DB::table('site_settings')->where('id', 1)->value('settings'), true);
        if (is_array($settings) && trim((string) ($settings['title_vi'] ?? '')) === 'Gamehot - Chơi game trực tiếp không cần tải') {
            unset($settings['title_vi']);
            DB::table('site_settings')->where('id', 1)->update(['settings' => json_encode($settings, JSON_UNESCAPED_UNICODE)]);
        }
    }
};
