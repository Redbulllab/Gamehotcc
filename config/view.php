<?php

return [

    'paths' => [
        resource_path('views'),
    ],

    /*
     * Mỗi bản phát hành (thư mục build riêng trên hosting) biên dịch Blade vào thư mục con riêng.
     * storage dùng chung giữa các bản và git archive đặt mtime file = giờ commit, nên nếu dùng chung
     * thư mục, trang được mở giữa lúc commit và lúc triển khai sẽ giữ bản biên dịch CŨ.
     */
    'compiled' => env('VIEW_COMPILED_PATH', storage_path('framework/views/'.substr(md5(base_path()), 0, 12))),

];
