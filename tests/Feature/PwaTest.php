<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Thêm vào Màn hình chính" / cài ứng dụng: manifest, biểu tượng, service worker, thẻ gợi ý */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_valid_and_localized(): void
    {
        $en = $this->get('/manifest.webmanifest?lang=en')->assertOk();
        $this->assertStringStartsWith('application/manifest+json', $en->headers->get('Content-Type'));
        $m = $en->json();

        $this->assertSame(config('app.name'), $m['name']);
        $this->assertSame('standalone', $m['display']);
        $this->assertSame('/', $m['scope']);
        $this->assertSame('/?source=pwa', $m['start_url']);
        // Đủ biểu tượng 192 + 512, có loại maskable (Android), file tồn tại thật
        $sizes = collect($m['icons'])->map(fn ($i) => $i['sizes'].'/'.$i['purpose'])->all();
        $this->assertEqualsCanonicalizing(['192x192/any', '512x512/any', '192x192/maskable', '512x512/maskable'], $sizes);
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $vi = $this->get('/manifest.webmanifest?lang=vi')->json();
        $this->assertSame('vi', $vi['lang']);
        $this->assertSame('/vi?source=pwa', $vi['start_url']);
        // Ngôn ngữ lạ => mặc định (tiếng Anh)
        $this->assertSame('en', $this->get('/manifest.webmanifest?lang=xx')->json('lang'));
    }

    public function test_pages_link_manifest_icons_and_install_prompt(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('rel="manifest" href="'.route('manifest', ['lang' => 'en']).'"', $html);
        $this->assertStringContainsString('rel="apple-touch-icon"', $html);
        $this->assertStringContainsString('apple-mobile-web-app-capable', $html);
        $this->assertStringContainsString('installApp({ autoShow: true })', $html);

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }

    public function test_install_prompt_does_not_auto_show_on_game_page(): void
    {
        $game = Game::factory()->published()->create();
        $v = GameVersion::create(['game_id' => $game->id, 'version_number' => 1, 'disk' => 'games', 'path' => 'x', 'status' => 'ready']);
        $game->forceFill(['current_version_id' => $v->id])->save();

        $this->get($game->fresh()->url())->assertOk()->assertSee('installApp({ autoShow: false })', false);
    }
}
