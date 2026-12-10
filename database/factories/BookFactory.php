<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'isbn' => fake()->unique()->isbn13(),
            'title' => fake()->sentence(4),
            'author_id' => Author::factory(),
            'publisher_id' => Publisher::factory(),
            'publication_year' => fake()->numberBetween(1950, (int) date('Y')),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Book $book): void {
            $book->authors()->sync([$book->author_id]);
            $book->genres()->attach(Genre::factory()->create());
        });
    }
}
