<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Library;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Library>
 */
class LibraryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Könyvtár',
            'address' => fake()->address(),
        ];
    }

    public function withAdmin(User $user): static
    {
        return $this->afterCreating(fn (Library $library) => $user->memberships()->create([
            'library_id' => $library->id,
            'role' => UserRole::Admin,
        ]));
    }
}
