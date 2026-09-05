<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;
use App\Models\Book;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'google_book_id' => Book::factory(['pages' => 500]),
            'spoiler' => $this->faker->boolean(),
            'progress_page' => $this->faker->numberBetween(1, 100),
            'content' => $this->faker->text(500), 
        ];
    }

    public function withoutBook(): static
    {
        return $this->state(fn (array $attributes) => [
            'google_book_id' => null,
            'progress_page' => null,
        ]);
    }

    public function withSpoiler(): static
    {
        return $this->state(fn (array $attributes) => [
            'spoiler' => true,
        ]);
    }

    public function withoutSpoiler(): static
    {
        return $this->state(fn (array $attributes) => [
            'spoiler' => false,
        ]);
    }
}
