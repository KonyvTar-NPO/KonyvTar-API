<?php

namespace Database\Factories;

use App\Enums\UserRole;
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
            'role' => UserRole::User,
        ];
    }
}
