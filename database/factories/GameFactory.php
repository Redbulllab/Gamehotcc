<?php

namespace Database\Factories;

use App\Enums\GameStatus;
use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Game> */
class GameFactory extends Factory
{
    protected $model = Game::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 99999),
            'name' => ['vi' => Str::title($name), 'en' => Str::title($name)],
            'description' => ['vi' => fake()->sentence(12), 'en' => fake()->sentence(12)],
            'instructions' => ['vi' => 'Dùng phím mũi tên để di chuyển.', 'en' => 'Use arrow keys to move.'],
            'status' => GameStatus::Draft,
            'published_at' => now(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => GameStatus::Published, 'published_at' => now()->subDay()]);
    }
}
