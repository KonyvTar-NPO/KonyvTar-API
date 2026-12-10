<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Library;
use App\Models\LibraryMembership;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_replays_successes_and_validation_failures(): void
    {
        $user = User::factory()->admin()->create();
        $book = Book::factory()->create(['title' => 'Before']);
        Sanctum::actingAs($user);
        $command = ['command_id' => fake()->uuid(), 'type' => 'book.update', 'target' => $book->isbn, 'expected_version' => 1, 'payload' => ['title' => 'After']];
        $this->postJson('/api/v1/sync/commands', ['commands' => [$command]])->assertOk()->assertJsonPath('results.0.status', 'succeeded');
        $this->postJson('/api/v1/sync/commands', ['commands' => [$command]])->assertJsonPath('results.0.replayed', true);
        $this->assertSame('After', $book->fresh()->title);
        $changed = $command;
        $changed['payload']['title'] = 'Different';
        $this->postJson('/api/v1/sync/commands', ['commands' => [$changed]])->assertJsonPath('results.0.status', 'conflict')->assertJsonPath('results.0.result.error', 'command_id_reused');

        $stale = $command;
        $stale['command_id'] = fake()->uuid();
        $this->postJson('/api/v1/sync/commands', ['commands' => [$stale]])->assertJsonPath('results.0.status', 'conflict')->assertJsonPath('results.0.result.error', 'stale_record');

        $invalid = ['command_id' => fake()->uuid(), 'type' => 'book.update', 'target' => $book->isbn, 'expected_version' => 2, 'payload' => ['title' => '']];
        $this->postJson('/api/v1/sync/commands', ['commands' => [$invalid]])->assertJsonPath('results.0.status', 'failed');
        $this->postJson('/api/v1/sync/commands', ['commands' => [$invalid]])->assertJsonPath('results.0.replayed', true);
    }

    public function test_sync_uses_existing_authorization_rules(): void
    {
        $user = User::factory()->create();
        $book = Book::factory()->create(['title' => 'Before']);
        $this->postJson('/api/v1/sync/commands', ['commands' => []])->assertStatus(401);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/sync/commands', ['commands' => [[
            'command_id' => fake()->uuid(), 'type' => 'book.update', 'target' => $book->isbn, 'expected_version' => 1, 'payload' => ['title' => 'After'],
        ]]])->assertJsonPath('results.0.status', 'failed')->assertJsonPath('results.0.result.error', 'forbidden');
        $this->assertSame('Before', $book->fresh()->title);
    }

    public function test_batch_continues_after_failure_and_preserves_input_order(): void
    {
        $user = User::factory()->admin()->create();
        $book = Book::factory()->create(['title' => 'Before']);
        Sanctum::actingAs($user);
        $response = $this->postJson('/api/v1/sync/commands', ['commands' => [
            ['command_id' => fake()->uuid(), 'type' => 'book.update', 'target' => $book->isbn, 'expected_version' => 1, 'payload' => ['title' => '']],
            ['command_id' => fake()->uuid(), 'type' => 'book.update', 'target' => $book->isbn, 'expected_version' => 1, 'payload' => ['title' => 'Updated']],
        ]]);

        $response->assertOk()->assertJsonPath('results.0.status', 'failed')->assertJsonPath('results.1.status', 'succeeded');
        $this->assertSame('Updated', $book->fresh()->title);
    }

    public function test_unexpected_failure_rolls_back_the_business_change_for_safe_retry(): void
    {
        $reader = User::factory()->create();
        $library = Library::factory()->create();
        LibraryMembership::factory()->create(['user_id' => $reader->id, 'library_id' => $library->id]);
        $copy = BookCopy::factory()->create(['library_id' => $library->id]);
        Sanctum::actingAs($reader);
        $command = ['command_id' => fake()->uuid(), 'type' => 'borrowing.create', 'payload' => ['inventory_code' => $copy->inventory_code]];
        $this->mock(NotificationService::class, function ($mock): void {
            $mock->shouldReceive('scheduleForBorrowing')->once()->andThrow(new \RuntimeException('simulated failure'));
        });

        $this->postJson('/api/v1/sync/commands', ['commands' => [$command]])->assertServerError();

        $this->assertDatabaseCount('borrowings', 0);
        $this->assertDatabaseCount('sync_commands', 0);
        $this->assertSame('available', $copy->fresh()->book_status->value);
    }
}
