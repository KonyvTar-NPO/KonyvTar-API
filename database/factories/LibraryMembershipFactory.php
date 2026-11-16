<?php

namespace Database\Factories;

use App\Enums\MembershipStatus;
use App\Models\Library;
use App\Models\LibraryMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LibraryMembership>
 */
class LibraryMembershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'library_id' => Library::factory(),
            'status' => MembershipStatus::Active,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MembershipStatus::Suspended,
        ]);
    }
}
