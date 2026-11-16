<?php

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Borrowing;
use App\Models\Library;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\NotificationDictionarySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(NotificationDictionarySeeder::class);
    }

    public function test_the_notification_dictionary_is_public(): void
    {
        $this->getJson('/api/v1/notification-dictionaries')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['type', 'message']],
            ]);
    }

    public function test_due_pending_notifications_are_sent_by_the_command(): void
    {
        $notification = Notification::factory()->create([
            'scheduled_at' => now()->subMinute(),
            'status' => NotificationStatus::Pending,
        ]);

        $this->artisan('app:dispatch-notifications')
            ->expectsOutput('Sent 1 notification(s), 0 failed.')
            ->assertSuccessful();

        $notification->refresh();

        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertNotNull($notification->sent_at);
    }

    public function test_future_notifications_are_not_sent(): void
    {
        $notification = Notification::factory()->create([
            'scheduled_at' => now()->addHour(),
            'status' => NotificationStatus::Pending,
        ]);

        $this->artisan('app:dispatch-notifications')->assertSuccessful();

        $this->assertSame(NotificationStatus::Pending, $notification->fresh()->status);
    }

    public function test_a_reader_only_sees_notifications_for_their_own_borrowings(): void
    {
        $reader = User::factory()->create();
        $other = User::factory()->create();

        $ownBorrowing = Borrowing::factory()->create(['user_id' => $reader->id]);
        $otherBorrowing = Borrowing::factory()->create(['user_id' => $other->id]);

        $own = Notification::factory()->create([
            'borrowing_id' => $ownBorrowing->id,
            'type' => NotificationType::Reminder,
        ]);
        Notification::factory()->create([
            'borrowing_id' => $otherBorrowing->id,
            'type' => NotificationType::Reminder,
        ]);

        Sanctum::actingAs($reader);

        $this->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
    }

    public function test_a_reader_cannot_view_another_readers_notification(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $borrowing = Borrowing::factory()->create(['user_id' => $owner->id]);
        $notification = Notification::factory()->create([
            'borrowing_id' => $borrowing->id,
            'type' => NotificationType::Reminder,
        ]);

        Sanctum::actingAs($intruder);

        $this->getJson('/api/v1/notifications/'.$notification->id)
            ->assertForbidden();
    }

    public function test_a_librarian_can_update_notifications_for_their_library(): void
    {
        $librarian = User::factory()->librarian()->create();
        $library = Library::factory()->withAdmin($librarian)->create();
        $borrowing = Borrowing::factory()->create(['library_id' => $library->id]);
        $notification = Notification::factory()->create([
            'borrowing_id' => $borrowing->id,
            'type' => NotificationType::Reminder,
        ]);

        Sanctum::actingAs($librarian);

        $this->patchJson('/api/v1/notifications/'.$notification->id, [
            'status' => 'sent',
        ])->assertOk()
            ->assertJsonPath('data.status', 'sent');

        $this->assertSame(NotificationStatus::Sent, $notification->fresh()->status);
    }

    public function test_a_librarian_cannot_update_notifications_for_another_library(): void
    {
        $librarian = User::factory()->librarian()->create();
        Library::factory()->withAdmin($librarian)->create();
        $otherLibrary = Library::factory()->create();

        $borrowing = Borrowing::factory()->create(['library_id' => $otherLibrary->id]);
        $notification = Notification::factory()->create([
            'borrowing_id' => $borrowing->id,
            'type' => NotificationType::Reminder,
        ]);

        Sanctum::actingAs($librarian);

        $this->patchJson('/api/v1/notifications/'.$notification->id, [
            'status' => 'sent',
        ])->assertForbidden();
    }
}
