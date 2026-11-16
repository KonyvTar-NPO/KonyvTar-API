<?php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Enums\BorrowingStatus;
use App\Enums\NotificationStatus;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Library;
use App\Models\LibraryMembership;
use App\Models\User;
use Database\Seeders\NotificationDictionarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BorrowingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(NotificationDictionarySeeder::class);
    }

    public function test_a_reader_can_borrow_an_available_copy(): void
    {
        [$reader, $library, $copy] = $this->readerWithMembership();

        Sanctum::actingAs($reader);

        $response = $this->postJson('/api/v1/borrowings', [
            'inventory_code' => $copy->inventory_code,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $reader->id)
            ->assertJsonPath('data.library_id', $library->id)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.notifications_count', 2);

        $this->assertSame(BookStatus::Borrowed, $copy->fresh()->book_status);
        $this->assertDatabaseHas('borrowings', [
            'inventory_code' => $copy->inventory_code,
            'user_id' => $reader->id,
            'status' => 'active',
        ]);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_a_reader_without_membership_cannot_borrow(): void
    {
        $reader = User::factory()->create();
        $copy = BookCopy::factory()->create();

        Sanctum::actingAs($reader);

        $this->postJson('/api/v1/borrowings', [
            'inventory_code' => $copy->inventory_code,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }

    public function test_a_reader_cannot_borrow_for_another_reader(): void
    {
        [$reader, , $copy] = $this->readerWithMembership();
        $other = User::factory()->create();

        Sanctum::actingAs($reader);

        $this->postJson('/api/v1/borrowings', [
            'inventory_code' => $copy->inventory_code,
            'user_id' => $other->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }

    public function test_a_librarian_can_lend_a_book_to_a_member(): void
    {
        $librarian = User::factory()->librarian()->create();
        $library = Library::factory()->withAdmin($librarian)->create();
        $reader = User::factory()->create();

        LibraryMembership::factory()->create([
            'user_id' => $reader->id,
            'library_id' => $library->id,
        ]);

        $copy = BookCopy::factory()->create(['library_id' => $library->id]);

        Sanctum::actingAs($librarian);

        $this->postJson('/api/v1/borrowings', [
            'inventory_code' => $copy->inventory_code,
            'user_id' => $reader->id,
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $reader->id)
            ->assertJsonPath('data.librarian_id', $librarian->id);
    }

    public function test_a_book_can_be_returned(): void
    {
        [$reader, , $copy] = $this->readerWithMembership();

        Sanctum::actingAs($reader);

        $borrowing = $this->postJson('/api/v1/borrowings', [
            'inventory_code' => $copy->inventory_code,
        ])->assertCreated();

        $this->postJson('/api/v1/borrowings/'.$borrowing->json('data.id').'/return', [
            'returned_at' => today()->toDateString(),
        ])->assertOk()
            ->assertJsonPath('data.status', 'returned');

        $this->assertSame(BookStatus::Available, $copy->fresh()->book_status);
        $this->assertSame(BorrowingStatus::Returned, Borrowing::first()->status);
        $this->assertDatabaseCount('notifications', 3); // 2 scheduled + return confirmation
        $this->assertDatabaseMissing('notifications', [
            'type' => 'reminder',
            'status' => NotificationStatus::Pending->value,
        ]);
    }

    public function test_an_overdue_borrowing_can_be_marked_as_lost(): void
    {
        $librarian = User::factory()->librarian()->create();
        $library = Library::factory()->withAdmin($librarian)->create();
        $reader = User::factory()->create();
        $copy = BookCopy::factory()->borrowed()->create(['library_id' => $library->id]);

        $borrowing = Borrowing::factory()->overdue()->create([
            'inventory_code' => $copy->inventory_code,
            'user_id' => $reader->id,
            'library_id' => $library->id,
        ]);

        Sanctum::actingAs($librarian);

        $this->postJson('/api/v1/borrowings/'.$borrowing->id.'/lost')
            ->assertOk()
            ->assertJsonPath('data.status', 'lost');

        $this->assertSame(BookStatus::Unavailable, $copy->fresh()->book_status);
    }

    public function test_the_overdue_command_updates_active_borrowings(): void
    {
        $borrowing = Borrowing::factory()->create([
            'borrowed_at' => today()->subDays(30),
            'due_date' => today()->subDay(),
        ]);

        $this->artisan('app:mark-overdue-borrowings')
            ->expectsOutput('Marked 1 borrowing(s) as overdue.')
            ->assertSuccessful();

        $this->assertSame(BorrowingStatus::Overdue, $borrowing->fresh()->status);
    }

    public function test_an_admin_can_delete_a_borrowing_and_release_the_copy(): void
    {
        $copy = BookCopy::factory()->borrowed()->create();
        $borrowing = Borrowing::factory()->create([
            'inventory_code' => $copy->inventory_code,
            'library_id' => $copy->library_id,
        ]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson('/api/v1/borrowings/'.$borrowing->id)->assertNoContent();

        $this->assertDatabaseMissing('borrowings', ['id' => $borrowing->id]);
        $this->assertSame(BookStatus::Available, $copy->fresh()->book_status);
    }

    public function test_a_reader_only_sees_their_own_borrowings(): void
    {
        [$reader] = $this->readerWithMembership();

        $own = Borrowing::factory()->create(['user_id' => $reader->id]);
        Borrowing::factory()->create();

        Sanctum::actingAs($reader);

        $this->getJson('/api/v1/borrowings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    /**
     * @return array{User, Library, BookCopy}
     */
    private function readerWithMembership(): array
    {
        $reader = User::factory()->create();
        $library = Library::factory()->create();

        LibraryMembership::factory()->create([
            'user_id' => $reader->id,
            'library_id' => $library->id,
        ]);

        $copy = BookCopy::factory()->create(['library_id' => $library->id]);

        return [$reader, $library, $copy];
    }
}
