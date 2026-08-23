<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'google_book_id' => $this->faker->uuid,
            'title' => $this->faker->sentence(3),
            'description' => $this->faker->text(500),
            'link_image' => $this->faker->imageUrl(),
            'publisher' => $this->faker->company(),
            'pages' => $this->faker->numberBetween(1, 1000),
            'genre' => $this->faker->word,
            'authors' => [$this->faker->name],
            'published_date' => $this->faker->date,
            'isbn_10' => $this->faker->isbn10,
            'isbn_13' => $this->faker->isbn13,
        ];
    }
}
