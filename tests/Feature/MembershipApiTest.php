<?php

namespace Tests\Feature;

use App\Enums\BorrowingStatus;
use App\Enums\UserRole;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Library;
use App\Models\LibraryMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MembershipApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reader_can_join_a_library(): void
    {
        $reader = User::factory()->create();
        $library = Library::factory()->create();

        Sanctum::actingAs($reader);

        $this->postJson('/api/v1/memberships', [
            'library_id' => $library->id,
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $reader->id)
            ->assertJsonPath('data.library_id', $library->id)
            ->assertJsonPath('data.role', 'user');

        $this->assertDatabaseHas('library_memberships', [
            'user_id' => $reader->id,
            'library_id' => $library->id,
            'role' => 'user',
        ]);
    }

    public function test_a_reader_cannot_join_the_same_library_twice(): void
    {
        $reader = User::factory()->create();
        $library = Library::factory()->create();

        LibraryMembership::factory()->create([
            'user_id' => $reader->id,
            'library_id' => $library->id,
        ]);

        Sanctum::actingAs($reader);

        $this->postJson('/api/v1/memberships', [
            'library_id' => $library->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('library_id');
    }

    public function test_a_reader_cannot_create_a_membership_for_someone_else(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        $library = Library::factory()->create();

        Sanctum::actingAs($actor);

        $this->postJson('/api/v1/memberships', [
            'library_id' => $library->id,
            'user_id' => $other->id,
        ])->assertForbidden();
    }

    public function test_a_librarian_cannot_assign_staff_roles(): void
    {
        $librarian = User::factory()->create();
        $library = Library::factory()->create();
        LibraryMembership::factory()->create([
            'user_id' => $librarian->id,
            'library_id' => $library->id,
            'role' => UserRole::Librarian,
        ]);
        $reader = User::factory()->create();

        $membership = LibraryMembership::factory()->create([
            'user_id' => $reader->id,
            'library_id' => $library->id,
        ]);

        Sanctum::actingAs($librarian);

        $this->patchJson('/api/v1/memberships/'.$membership->id, [
            'role' => 'librarian',
        ])->assertForbidden();
    }

    public function test_a_librarian_cannot_manage_memberships_in_another_library(): void
    {
        $librarian = User::factory()->create();
        $library = Library::factory()->create();
        LibraryMembership::factory()->create([
            'user_id' => $librarian->id,
            'library_id' => $library->id,
            'role' => UserRole::Librarian,
        ]);
        $otherLibrary = Library::factory()->create();

        $membership = LibraryMembership::factory()->create([
            'library_id' => $otherLibrary->id,
        ]);

        Sanctum::actingAs($librarian);

        $this->patchJson('/api/v1/memberships/'.$membership->id, [
            'role' => 'user',
        ])->assertForbidden();
    }

    public function test_a_membership_with_open_borrowings_cannot_be_deleted(): void
    {
        $reader = User::factory()->create();
        $library = Library::factory()->create();
        $membership = LibraryMembership::factory()->create([
            'user_id' => $reader->id,
            'library_id' => $library->id,
        ]);

        $copy = BookCopy::factory()->create(['library_id' => $library->id]);

        Borrowing::factory()->create([
            'inventory_code' => $copy->inventory_code,
            'user_id' => $reader->id,
            'library_id' => $library->id,
            'status' => BorrowingStatus::Active,
        ]);

        Sanctum::actingAs($reader);

        $this->deleteJson('/api/v1/memberships/'.$membership->id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'This membership cannot be removed while the reader has open borrowings in the library.');

        $this->assertDatabaseHas('library_memberships', ['id' => $membership->id]);
    }

    public function test_a_reader_only_sees_their_own_memberships(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();

        $own = LibraryMembership::factory()->create(['user_id' => $reader->id]);
        LibraryMembership::factory()->create(['user_id' => $other->id]);

        Sanctum::actingAs($reader);

        $this->getJson('/api/v1/memberships')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }
}
