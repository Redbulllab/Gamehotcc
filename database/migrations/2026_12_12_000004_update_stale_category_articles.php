<?php

use App\Support\CatalogCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bài giới thiệu danh mục viết khi kho còn ít game: "bộ sưu tập còn nhỏ", nhắc game chưa đăng (Kho Hoang).
 * Thay đúng từng câu; câu đã được sửa ở quản trị thì không khớp => giữ nguyên.
 */
return new class extends Migration
{
    private const REPLACE = [
            'Our puzzle collection is small but varied on purpose. You will find two classic board games with real AI opponents, a sweet match-3, a relaxing pipe puzzle and a physics maze, so you can pick between deep strategy and a calm ten-minute brain break.'
                => 'The puzzle collection has grown a lot: screw and bolt puzzles, color sorting, match-3 and tile matching, 2048-style number merges, plus classic board games with real AI opponents, so you can pick between deep strategy and a calm ten-minute brain break.',
            'Bộ sưu tập gồm hai trò cờ kinh điển có máy biết tính nước, một game xếp kẹo, một game nối ống nước và một mê cung vật lý 3D.'
                => 'Bộ sưu tập nay đã lớn hơn nhiều: game vặn ốc, xếp màu, xếp kẹo match-3, ghép ô, ghép số kiểu 2048, cùng các trò cờ kinh điển có máy biết tính nước.',
            'This category is new and still small. Right now it holds one game, and we add more as the site grows every week. Keep an eye on [new games](page:new) so you do not miss the next one.'
                => 'We add new adventure games regularly. Keep an eye on [new games](page:new) so you do not miss the next one.',
            'Đây là danh mục mới nên hiện mới có một game, và sẽ có thêm khi kho game của chúng tôi lớn dần mỗi tuần. Hãy ghé mục [game mới](page:new) để không bỏ lỡ.'
                => 'Chúng tôi thường xuyên thêm game phiêu lưu mới. Hãy ghé mục [game mới](page:new) để không bỏ lỡ.',
            'One exception: [Abandoned Warehouse](game:kho-hoang) needs a keyboard and mouse, so play it on desktop.'
                => 'A few games are built for keyboard and mouse, so check the controls on the game page before you play on a phone.',
            'Almost all of them, yes, with on-screen joysticks and buttons. Abandoned Warehouse is the exception: it is designed for keyboard and mouse on desktop.'
                => 'Most of them, yes, with on-screen joysticks and buttons. A few are built for keyboard and mouse, so check the controls on the game page first.',
            'Riêng [Kho Hoang](game:kho-hoang) cần bàn phím và chuột nên chỉ chơi trên máy tính.'
                => 'Một số game được làm cho bàn phím và chuột, hãy xem phần điều khiển trên trang game trước khi chơi trên điện thoại.',
            'Hầu hết đều được, với joystick và nút bấm cảm ứng trên màn hình. Ngoại lệ là Kho Hoang, game này cần bàn phím và chuột nên chỉ chơi trên máy tính.'
                => 'Hầu hết đều được, với joystick và nút bấm cảm ứng trên màn hình. Một số game được làm cho bàn phím và chuột, hãy xem phần điều khiển trên trang game trước.',
    ];

    public function up(): void
    {
        foreach (DB::table('category_articles')->get(['id', 'body', 'faq']) as $row) {
            $update = [];
            foreach (['body', 'faq'] as $column) {
                $texts = (array) json_decode((string) $row->$column, true);
                $new = array_map(fn ($t) => is_string($t) ? strtr($t, self::REPLACE) : $t, $texts);
                if ($new !== $texts) {
                    $update[$column] = json_encode($new, JSON_UNESCAPED_UNICODE);
                }
            }
            if ($update) {
                DB::table('category_articles')->where('id', $row->id)->update($update);
            }
        }
        CatalogCache::flush();
    }
};
