<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name' => 'Anna',
            'last_name' => 'Nagy',
            'email' => 'anna@example.com',
            'phone_number' => '+36301234567',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'gdpr_accepted' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.email', 'anna@example.com')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.status', 'active')
            ->assertJsonStructure([
                'message',
                'token',
                'token_type',
                'user' => ['id', 'first_name', 'last_name', 'email'],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'anna@example.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_a_user_can_login_and_receive_a_token(): void
    {
        $user = User::factory()->withPassword('Secret123!')->create();

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Secret123!',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonStructure(['token', 'token_type', 'user']);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'phpunit',
        ]);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_an_authenticated_user_can_view_their_profile(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_an_inactive_user_cannot_use_the_api(): void
    {
        Sanctum::actingAs(User::factory()->suspended()->create());

        $this->getJson('/api/v1/auth/me')->assertForbidden();
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = User::factory()->withPassword('Secret123!')->create();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'Secret123!',
        ])->assertOk();

        $this->withToken($login->json('token'))
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_a_user_can_log_in_with_a_one_time_code(): void
    {
        $user = User::factory()->create();

        $request = $this->postJson('/api/v1/auth/otp/request', [
            'email' => $user->email,
        ])->assertStatus(202)
            ->assertJsonStructure(['message', 'debug_code']);

        $this->postJson('/api/v1/auth/otp/verify', [
            'email' => $user->email,
            'code' => $request->json('debug_code'),
        ])->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_a_user_can_reset_their_password(): void
    {
        $user = User::factory()->create();

        $forgot = $this->postJson('/api/v1/auth/password/forgot', [
            'email' => $user->email,
        ])->assertStatus(202)
            ->assertJsonStructure(['debug_token']);

        $this->postJson('/api/v1/auth/password/reset', [
            'email' => $user->email,
            'token' => $forgot->json('debug_token'),
            'password' => 'NewSecret123!',
            'password_confirmation' => 'NewSecret123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewSecret123!', $user->fresh()->password_hash));
    }
}
