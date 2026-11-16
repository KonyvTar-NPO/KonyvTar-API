<?php

namespace Database\Factories;

use App\Enums\BorrowingStatus;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Borrowing>
 */
class BorrowingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventory_code' => BookCopy::factory(),
            'user_id' => User::factory(),
            'library_id' => fn (array $attributes) => BookCopy::find($attributes['inventory_code'])->library_id,
            'librarian_id' => null,
            'borrowed_at' => today()->subDays(5),
            'due_date' => today()->addDays(16),
            'returned_at' => null,
            'status' => BorrowingStatus::Active,
            'notify_by_email' => true,
        ];
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'borrowed_at' => today()->subDays(30),
            'due_date' => today()->subDays(9),
            'status' => BorrowingStatus::Overdue,
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes) => [
            'returned_at' => today(),
            'status' => BorrowingStatus::Returned,
        ]);
    }
}
