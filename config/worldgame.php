<?php

/*
|--------------------------------------------------------------------------
| Cấu hình riêng của GameWorldHot (gameworldhot.com)
|--------------------------------------------------------------------------
| Mọi giá trị phụ thuộc môi trường (tên miền, bí mật) đều đọc từ .env để
| có thể đổi tên miền / chuyển sang S3-CDN mà không sửa code.
*/

return [

    // Ngôn ngữ hỗ trợ. Ngôn ngữ ĐẦU TIÊN là mặc định (URL không có tiền tố): / = tiếng Anh,
    // các ngôn ngữ khác có tiền tố: /vi/...
    'locales' => [
        'en' => ['name' => 'English', 'og' => 'en_US'],
        'vi' => ['name' => 'Tiếng Việt', 'og' => 'vi_VN'],
    ],

    // Xác minh công cụ quản trị tìm kiếm bằng thẻ <meta> (chỉ cần khi KHÔNG xác minh bằng DNS).
    // Chỉ dán phần content="..." mà Google/Bing đưa, ví dụ GOOGLE_SITE_VERIFICATION=AbCdEf123...
    'seo' => [
        'google_verification' => env('GOOGLE_SITE_VERIFICATION'),
        'bing_verification' => env('BING_SITE_VERIFICATION'),
    ],

    // IndexNow: báo ngay cho Bing, Yandex… khi game được xuất bản/sửa/gỡ (chỉ chạy ở production).
    // INDEXNOW_KEY: chuỗi ngẫu nhiên 32 ký tự a-z0-9 (CÔNG KHAI, phục vụ tại /{key}.txt). Tạo: php artisan seo:indexnow --make-key
    'indexnow' => [
        'key' => env('INDEXNOW_KEY'),
        'enabled' => (bool) env('INDEXNOW_ENABLED', true),
        'endpoint' => env('INDEXNOW_ENDPOINT', 'https://api.indexnow.org/indexnow'),
    ],

    'games' => [
        // Disk chứa file game đã giải nén (xem config/filesystems.php)
        'disk' => env('GAMES_DISK', 'games'),

        // Gốc URL phục vụ file game – PHẢI khác origin với APP_URL
        'url' => rtrim(env('GAMES_URL', 'http://games.localhost'), '/'),

        'upload' => [
            'max_mb' => (int) env('GAME_UPLOAD_MAX_MB', 200),
            'max_files' => 5000,
            'max_uncompressed_mb' => 500,      // chống zip bomb
            'entry_file' => 'index.html',
            // Chỉ cho phép các phần mở rộng tĩnh – không có .php, .exe, .sh...
            'allowed_extensions' => [
                'html', 'htm', 'js', 'mjs', 'css', 'json', 'map', 'txt', 'xml', 'wasm',
                'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'bmp', 'ktx2', 'basis',
                'mp3', 'ogg', 'wav', 'm4a', 'aac', 'opus', 'webm', 'mp4',
                'ttf', 'otf', 'woff', 'woff2', 'fnt',
                'glb', 'gltf', 'bin', 'obj', 'mtl', 'fbx', 'hdr', 'exr',
                'atlas', 'tmx', 'tsx', 'csv',
            ],
        ],

        // Thuộc tính sandbox cho iframe. KHÔNG thêm allow-same-origin cùng
        // origin với site chính (game nằm trên origin riêng nên an toàn).
        'iframe_sandbox' => 'allow-scripts allow-same-origin allow-pointer-lock allow-popups allow-popups-to-escape-sandbox allow-orientation-lock',
        'iframe_allow' => 'autoplay; fullscreen; gamepad; accelerometer; gyroscope; clipboard-write',
    ],

    'anticheat' => [
        // Bí mật HMAC để ký token phiên chơi
        'session_secret' => env('GAME_SESSION_SECRET'),
        'session_ttl_hours' => 6,
        // Heartbeat từ SDK – dùng để tính thời gian chơi thực
        'heartbeat_seconds' => 15,
        // Khoảng tối đa (giây) được cộng giữa 2 heartbeat – mất heartbeat thì không được cộng bù
        'heartbeat_cap_seconds' => 40,
        // Số lần gửi điểm tối đa / phút / người chơi / game
        'score_rate_per_minute' => 10,
        // Dung sai cho giới hạn điểm theo thời gian (1.2 = cho phép vượt 20%)
        'score_tolerance' => 1.2,
        // Số lần mở khóa thành tích tối đa / phút / người chơi
        'achievement_rate_per_minute' => 20,
    ],

    'saves' => [
        'max_kb' => 256,          // kích thước tối đa mỗi slot
        'max_slots' => 5,         // số slot tối đa mỗi game
    ],

    // SDK phục vụ trên CHÍNH tên miền game => game chỉ cần <script src="/sdk/wg-sdk.v1.js">
    'sdk' => [
        'file' => 'wg-sdk.v1.js',
    ],

    'xp' => [
        'per_play' => 5,              // mỗi phiên chơi >= 60 giây
        'per_play_daily_cap' => 100,  // tối đa XP từ việc chơi / ngày
        'daily_login' => 10,
        // XP cần để lên cấp n: base * n^exponent
        'level_base' => 100,
        'level_exponent' => 1.5,
    ],

    'leaderboard' => [
        'size' => 100,               // số dòng hiển thị
        // Ranh giới "hôm nay" / "tuần này" theo giờ của thị trường chính
        'timezone' => env('LEADERBOARD_TIMEZONE', 'Asia/Ho_Chi_Minh'),
        'daily_ttl_days' => 3,
        'weekly_ttl_days' => 15,
    ],

    'comments' => [
        'min_length' => 2,
        'max_length' => 1000,
        'per_minute' => 3,
        // Bình luận được duyệt tự động, TRỪ: có đường link, hoặc tài khoản mới tạo < N giờ
        // => chờ quản trị viên duyệt (Giai đoạn 6). Đặt true để duyệt tay mọi bình luận.
        'require_approval' => false,
        'new_account_hours' => 24,
    ],

    'avatar' => [
        'max_kb' => 2048,
        'size' => 256,               // cắt vuông, lưu WebP
    ],

    'ads' => [
        // ca-pub-XXXXXXXXXXXXXXXX – để trống: không tải AdSense (dev: hiện khung giả lập)
        'adsense_client' => env('ADSENSE_CLIENT'),
        // ID các đơn vị quảng cáo hiển thị (tạo trong AdSense > Quảng cáo > Theo đơn vị quảng cáo)
        'slots' => [
            'home_top' => env('ADSENSE_SLOT_HOME_TOP'),
            'list_top' => env('ADSENSE_SLOT_LIST_TOP'),
            'game_sidebar' => env('ADSENSE_SLOT_GAME_SIDEBAR'),
            'game_below' => env('ADSENSE_SLOT_GAME_BELOW'),
        ],
        // Quảng cáo xen giữa trong game dùng "AdSense for Games" (H5 Games Ads, Ad Placement API).
        // Cần Google duyệt tài khoản cho H5 games trước khi bật.
        'h5_games' => (bool) env('ADSENSE_H5_GAMES', false),
        // data-adbreak-test="on": quảng cáo thử, không tính tiền – bật khi đang thử nghiệm
        'test_mode' => (bool) env('ADSENSE_TEST_MODE', false),
        // Khoảng cách tối thiểu giữa 2 quảng cáo xen giữa (giây)
        'interstitial_min_interval' => 180,
        // Không hiện quảng cáo xen giữa trong N giây đầu
        'interstitial_grace_period' => 60,
    ],

    // Chế độ online 1v1 (server realtime: thư mục realtime/, chạy bằng supervisor sau nginx /mp/)
    'multiplayer' => [
        'enabled' => (bool) env('MP_ENABLED', true),
        // URL WebSocket game kết nối tới. Mặc định: APP_URL đổi http->ws + /mp/ (nginx chuyển tiếp)
        'url' => env('MP_URL') ?: preg_replace('#^http#', 'ws', rtrim((string) env('APP_URL', 'http://localhost'), '/')).'/mp/',
        // Bí mật chung với server realtime. Trống => suy ra từ GAME_SESSION_SECRET (server realtime làm y hệt)
        'secret' => env('MP_SECRET') ?: (env('GAME_SESSION_SECRET') ? hash_hmac('sha256', 'multiplayer', (string) env('GAME_SESSION_SECRET')) : null),
        // Vé chỉ dùng để mở kết nối => sống ngắn
        'ticket_ttl' => 120,
        // Lệch giờ tối đa (giây) cho kết quả trận server realtime gửi về
        'result_max_skew' => 300,
    ],

    // Proxy/CDN tin cậy: "*" | "ip1,ip2" | trống (xem App\Http\Middleware\TrustProxies)
    'trusted_proxies' => env('TRUSTED_PROXIES', ''),

    // Thông tin hiển thị trên trang pháp lý / liên hệ – ĐIỀN THÔNG TIN THẬT trước khi chạy chính thức
    'legal' => [
        'owner' => env('LEGAL_OWNER', '[Tên cá nhân/doanh nghiệp]'),
        'email' => env('LEGAL_EMAIL', 'support@example.com'),
        'address' => env('LEGAL_ADDRESS', '[Địa chỉ liên hệ]'),
        'updated_at' => '2026-11-14',
    ],

];
