<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Borrowing;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'borrowing_id' => Borrowing::factory(),
            'type' => NotificationType::Reminder,
            'channel' => NotificationChannel::Email,
            'scheduled_at' => now(),
            'sent_at' => null,
            'status' => NotificationStatus::Pending,
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'sent_at' => now(),
            'status' => NotificationStatus::Sent,
        ]);
    }
}
