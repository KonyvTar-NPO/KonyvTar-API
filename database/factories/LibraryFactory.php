<?php

namespace Database\Factories;

use App\Models\Library;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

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
            'qr_code_token' => Str::random(48),
            'admin_user_id' => null,
        ];
    }

    public function withAdmin(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'admin_user_id' => $user->id,
        ]);
    }
}
