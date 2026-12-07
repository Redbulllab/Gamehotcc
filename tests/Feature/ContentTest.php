<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Game;
use App\Models\GameVersion;
use App\Services\Content\ContentRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Nội dung Markdown: blog, trang giới thiệu, bài giới thiệu danh mục + FAQ */
class ContentTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = storage_path('framework/testing/content-'.uniqid());
        $files = [
            'blog/chess.en.md' => "---\nslug: how-to-play-chess\ntitle: How to Play Chess\ndescription: Chess rules.\ndate: 2026-01-10\ncover: co-vua\ngames: co-vua\ncategories: board\n---\nIntro with [our chess](game:co-vua) and [gomoku](post:gomoku).\n\n## Setup\nText.\n\n{{games:co-vua,missing-game}}\n\n[FIDE](https://www.fide.com/)\n",
            'blog/chess.vi.md' => "---\nslug: cach-choi-co-vua\ntitle: Cách chơi cờ vua\ndescription: Luật cờ vua.\ndate: 2026-01-10\ncover: co-vua\ngames: co-vua\ncategories: board\n---\nXem [cờ caro](post:gomoku).\n",
            'blog/gomoku.en.md' => "---\nslug: gomoku-rules\ntitle: Gomoku Rules\ndescription: Five in a row.\ndate: 2026-01-05\ngames: co-vua\ncategories: board\n---\nText.\n",
            'blog/future.en.md' => "---\nslug: future-post\ntitle: Future\ndescription: Later.\ndate: 2099-01-01\n---\nSoon.\n",
            'categories/board.en.md' => "---\nintro: Play board games free.\n---\n## Board games online\nBody text.\n\n<!-- faq -->\n### Is it free?\nYes, **100%** free.\n\n### Phone?\nYes.\n",
            'pages/about.en.md' => "---\ntitle: About Us\ndescription: Who we are.\nlead: We make games.\n---\n## Who we are\nA small studio. [Blog](page:blog)\n",
            'pages/about.vi.md' => "---\ntitle: Giới thiệu\ndescription: Chúng tôi là ai.\n---\nXin chào.\n",
        ];
        foreach ($files as $path => $text) {
            File::ensureDirectoryExists(dirname("{$this->root}/{$path}"));
            File::put("{$this->root}/{$path}", $text);
        }
        $this->app->instance(ContentRepository::class, new ContentRepository($this->root));
    }

    /** Game đã xuất bản có phiên bản chạy được (scope published() yêu cầu current_version_id) */
    private function game(array $attrs = []): Game
    {
        $game = Game::factory()->published()->create($attrs);
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->save();

        return $game->fresh();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public function test_blog_index_lists_published_posts_only(): void
    {
        $this->get('/blog')->assertOk()
            ->assertSee('How to Play Chess')->assertSee('Gomoku Rules')
            ->assertDontSee('Future');
        $this->get('/vi/blog')->assertOk()->assertSee('Cách chơi cờ vua')->assertDontSee('Gomoku Rules');
    }

    public function test_post_page_rewrites_links_and_renders_game_cards(): void
    {
        $game = $this->game(['slug' => 'co-vua', 'name' => ['en' => 'Chess', 'vi' => 'Cờ vua']]);

        $html = $this->get('/blog/how-to-play-chess')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.$game->url('en').'"', $html);
        $this->assertStringContainsString('href="'.lroute('blog.show', ['slug' => 'gomoku-rules'], 'en').'"', $html);
        $this->assertStringContainsString('<h2 id="setup">Setup</h2>', $html);
        $this->assertStringContainsString('class="wg-games', $html);            // hàng thẻ game, bỏ qua game không tồn tại
        $this->assertStringContainsString('target="_blank" rel="noopener"', $html);
        $this->assertStringContainsString('"@type":"BlogPosting"', $html);
        // hreflang trỏ đúng slug từng ngôn ngữ
        $this->assertStringContainsString('hreflang="vi" href="'.url('/vi/blog/cach-choi-co-vua').'"', $html);
        $this->assertStringContainsString('rel="canonical" href="'.url('/blog/how-to-play-chess').'"', $html);
        // Bài chỉ có tiếng Anh => link post: tiếng Việt về trang blog
        $this->assertStringContainsString('href="'.url('/vi/blog').'"', $this->get('/vi/blog/cach-choi-co-vua')->assertOk()->getContent());
    }

    public function test_slug_of_other_language_redirects_and_unknown_is_404(): void
    {
        $this->get('/vi/blog/how-to-play-chess')->assertRedirect(url('/vi/blog/cach-choi-co-vua'))->assertStatus(301);
        $this->get('/blog/cach-choi-co-vua')->assertRedirect(url('/blog/how-to-play-chess'));
        $this->get('/blog/future-post')->assertNotFound();
        $this->get('/blog/nope')->assertNotFound();
        $this->get('/vi/blog/gomoku-rules')->assertNotFound();   // không có bản tiếng Việt
    }

    public function test_about_page(): void
    {
        $this->get('/about')->assertOk()->assertSee('About Us')->assertSee('We make games.')
            ->assertSee('"@type":"AboutPage"', false)->assertSee('href="'.url('/blog').'"', false);
        $this->get('/vi/gioi-thieu')->assertOk()->assertSee('Giới thiệu');
        $this->get('/gioi-thieu')->assertRedirect('/vi/gioi-thieu');
    }

    public function test_category_page_shows_article_faq_and_related_posts(): void
    {
        $category = Category::create(['slug' => 'board', 'name' => ['en' => 'Board', 'vi' => 'Cờ']]);
        $this->game()->categories()->attach($category->id, ['is_primary' => true]);

        $this->get('/category/board')->assertOk()
            ->assertSee('Play board games free.')
            ->assertSee('Board games online')
            ->assertSee('Is it free?')
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('How to Play Chess');
        // Trang 2 không lặp lại bài giới thiệu
        $this->get('/category/board?page=2')->assertOk()->assertDontSee('Board games online');
        // Chưa có bản tiếng Việt => trang vẫn chạy với mô tả mặc định
        $this->get('/vi/the-loai/board')->assertOk()->assertDontSee('Is it free?');
    }

    public function test_links_to_unpublished_games_become_plain_text(): void
    {
        $html = $this->get('/blog/how-to-play-chess')->assertOk()->getContent();
        $this->assertStringContainsString('our chess', $html);
        $this->assertStringNotContainsString('/game/co-vua"', $html);
    }

    public function test_duplicate_hosts_redirect_and_thin_lists_are_noindex(): void
    {
        config(['app.url' => 'https://example.test']);
        $this->get('http://www.example.test/blog?x=1')->assertStatus(301)->assertRedirect('https://example.test/blog?x=1');
        $this->get('https://example.test/blog')->assertOk();

        Category::create(['slug' => 'empty', 'name' => ['en' => 'Empty', 'vi' => 'Trống']]);
        $this->get('https://example.test/category/empty')->assertOk()->assertSee('noindex, follow', false);
        $this->get('https://example.test/new?sort=new')->assertOk()->assertSee('noindex, follow', false);
    }

    public function test_game_page_links_related_posts(): void
    {
        $game = $this->game(['slug' => 'co-vua']);

        $this->get($game->url('en'))->assertOk()->assertSee('How to Play Chess')->assertSee('Gomoku Rules');
    }

    public function test_sitemap_contains_about_and_posts_with_alternates(): void
    {
        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('<loc>'.url('/about').'</loc>', $xml);
        $this->assertStringContainsString('<loc>'.url('/vi/blog/cach-choi-co-vua').'</loc>', $xml);
        $this->assertStringContainsString('hreflang="en" href="'.url('/blog/how-to-play-chess').'"', $xml);
        $this->assertStringNotContainsString('future-post', $xml);
    }

    /** Blade (Laravel 12) coi "@context" là directive => JSON-LD hỏng. Mọi khối JSON-LD phải là JSON hợp lệ có @context */
    public function test_structured_data_is_valid_json(): void
    {
        Category::create(['slug' => 'board', 'name' => ['en' => 'Board']]);
        $this->game()->categories()->attach(Category::first()->id, ['is_primary' => true]);

        foreach (['/', '/blog', '/blog/how-to-play-chess', '/about', '/category/board'] as $url) {
            preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $this->get($url)->getContent(), $m);
            $this->assertNotEmpty($m[1], $url);
            foreach ($m[1] as $json) {
                $data = json_decode($json, true);
                $this->assertIsArray($data, "{$url}: JSON-LD không hợp lệ");
                $this->assertSame('https://schema.org', $data['@context'] ?? null, $url);
            }
        }
    }

    public function test_real_content_files_are_valid(): void
    {
        $repo = new ContentRepository(resource_path('content'));
        $posts = $repo->posts('en');
        $this->assertNotEmpty($posts);
        foreach ($posts as $post) {
            $this->assertArrayHasKey('vi', $repo->translations($post->key), "{$post->key} thiếu bản tiếng Việt");
            foreach (['slug', 'title', 'description', 'date'] as $field) {
                $this->assertNotNull($post->get($field), "{$post->key}: thiếu {$field}");
            }
            $this->assertStringNotContainsString('](game:', $post->html);
        }
        $this->assertNotNull($repo->page('about', 'en'));
        $this->assertNotNull($repo->page('about', 'vi'));
        $this->assertNotEmpty($repo->category('action', 'vi')?->faq);
    }
}
