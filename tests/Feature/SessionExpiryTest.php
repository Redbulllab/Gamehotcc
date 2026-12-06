<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Lỗi 419 / "vừa đăng nhập lại như bị đăng xuất" do trình duyệt khôi phục trang cũ khi bấm Quay lại */
class SessionExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_html_pages_are_not_kept_in_back_forward_cache(): void
    {
        foreach (['/', '/login'] as $url) {
            $cache = (string) $this->get($url)->assertOk()->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cache, $url);
        }
    }

    public function test_json_responses_keep_their_cache_headers(): void
    {
        $cache = (string) $this->get(route('csrf.token'))->assertOk()->assertJsonStructure(['token'])->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringNotContainsString('no-store', (string) $this->get('/robots.txt')->headers->get('Cache-Control'));
    }

    public function test_expired_csrf_on_form_redirects_back_with_message(): void
    {
        Route::middleware('web')->post('/_test-419', fn () => throw new TokenMismatchException);

        $this->from('/login')->post('/_test-419', ['email' => 'a@b.c', 'password' => 'secret'])
            ->assertRedirect('/login')
            ->assertSessionHas('error')
            ->assertSessionHasInput('email', 'a@b.c')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_expired_csrf_on_api_stays_419_json(): void
    {
        Route::middleware('web')->post('/api/play/_test-419', fn () => throw new TokenMismatchException);

        $this->postJson('/api/play/_test-419')->assertStatus(419);
    }
}
