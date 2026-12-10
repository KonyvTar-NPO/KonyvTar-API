<?php

namespace Database\Factories;

use App\Models\LoginOtpToken;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<LoginOtpToken>
 */
class LoginOtpTokenFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token' => Hash::make('123456'),
            'used' => false,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ];
    }
}
