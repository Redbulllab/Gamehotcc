<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\ScoreStatus;
use App\Models\Game;
use App\Models\GameSession;
use App\Models\GameVersion;
use App\Models\Score;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_catalog_with_translations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $game = Game::where('slug', 'ran-san-moi')->with('categories', 'tags', 'achievements')->firstOrFail();

        $this->assertSame('Rắn săn mồi', $game->getTranslation('name', 'vi'));
        $this->assertSame('Snake Hunt', $game->getTranslation('name', 'en'));
        $this->assertSame('arcade', $game->primaryCategory()->slug);
        $this->assertCount(3, $game->achievements);
        $this->assertStringContainsString('Snake Hunt', $game->search_text);
        $this->assertTrue(User::where('username', 'admin')->firstOrFail()->isAdmin());
    }

    public function test_published_scope_requires_a_ready_version(): void
    {
        $game = Game::factory()->published()->create();
        $this->assertSame(0, Game::published()->count());

        $version = GameVersion::create([
            'game_id' => $game->id, 'version_number' => 1, 'disk' => 'games',
            'path' => "{$game->id}/abc", 'status' => 'ready',
        ]);
        $game->forceFill(['current_version_id' => $version->id])->save();

        $this->assertSame(1, Game::published()->count());
        $this->assertSame(GameStatus::Published, $game->fresh()->status);
    }

    public function test_session_and_score_relations(): void
    {
        $user = User::factory()->create();
        $game = Game::factory()->create();

        $session = GameSession::create([
            'game_id' => $game->id, 'user_id' => $user->id, 'started_at' => now(),
        ]);
        $this->assertSame(26, strlen($session->id)); // ULID

        Score::create(['game_id' => $game->id, 'user_id' => $user->id, 'game_session_id' => $session->id, 'score' => 1200]);

        $this->assertSame(1, $game->scores()->valid()->count());
        $this->assertSame(ScoreStatus::Valid, $session->scores()->first()->status);
    }

    public function test_level_formula(): void
    {
        $this->assertSame(1, User::levelForXp(0));
        $this->assertSame(2, User::levelForXp(100));
        $this->assertGreaterThan(User::levelForXp(1000), User::levelForXp(10000));
    }
}
