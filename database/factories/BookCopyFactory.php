<?php

namespace Database\Factories;

use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Library;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_code' => strtoupper(fake()->unique()->bothify('??-####')),
            'isbn' => Book::factory(),
            'library_id' => Library::factory(),
            'book_condition' => BookCondition::Good,
            'book_status' => BookStatus::Available,
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn (array $attributes) => [
            'book_status' => BookStatus::Borrowed,
        ]);
    }

    public function damaged(): static
    {
        return $this->state(fn (array $attributes) => [
            'book_condition' => BookCondition::Damaged,
        ]);
    }

    public function unusable(): static
    {
        return $this->state(fn (array $attributes) => [
            'book_condition' => BookCondition::Unusable,
            'book_status' => BookStatus::Unavailable,
        ]);
    }

    public static function codeFor(string $prefix = 'CP'): string
    {
        return strtoupper($prefix.'-'.Str::upper(Str::random(4)));
    }
}
