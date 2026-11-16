<?php

namespace Database\Factories;

use App\Enums\NotificationType;
use App\Models\NotificationDictionary;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationDictionary>
 */
class NotificationDictionaryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => NotificationType::Reminder->value,
            'message' => 'Kedves {name}! A(z) „{title}” könyv határideje {due_date}.',
        ];
    }
}
