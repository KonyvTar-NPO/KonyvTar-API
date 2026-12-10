<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Library;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $passwordHash;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone_number' => fake()->optional()->phoneNumber(),
            'password_hash' => static::$passwordHash ??= Hash::make('password'),
            'status' => UserStatus::Active,
            'gdpr_accepted' => true,
            'gdpr_accepted_at' => now(),
        ];
    }

    public function admin(): static
    {
        return $this->afterCreating(fn (User $user) => $user->memberships()->create([
            'library_id' => Library::factory()->create()->id,
            'role' => UserRole::Admin,
        ]));
    }

    public function librarian(): static
    {
        return $this->afterCreating(fn (User $user) => $user->memberships()->create([
            'library_id' => Library::factory()->create()->id,
            'role' => UserRole::Librarian,
        ]));
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Pending,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => UserStatus::Suspended,
        ]);
    }

    public function withPassword(string $password): static
    {
        return $this->state(fn (array $attributes) => [
            'password_hash' => Hash::make($password),
        ]);
    }
}
