<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Borrowing;
use App\Models\Notification;
use App\Models\NotificationDictionary;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function scheduleForBorrowing(Borrowing $borrowing): void
    {
        if (! $borrowing->notify_by_email) {
            return;
        }

        $reminderAt = $borrowing->due_date->copy()->subDays(2)->setTime(8, 0);
        $overdueAt = $borrowing->due_date->copy()->addDay()->setTime(8, 0);

        Notification::create([
            'borrowing_id' => $borrowing->id,
            'type' => NotificationType::Reminder,
            'channel' => NotificationChannel::Email,
            'scheduled_at' => $reminderAt,
            'status' => NotificationStatus::Pending,
        ]);

        Notification::create([
            'borrowing_id' => $borrowing->id,
            'type' => NotificationType::Overdue,
            'channel' => NotificationChannel::Email,
            'scheduled_at' => $overdueAt,
            'status' => NotificationStatus::Pending,
        ]);
    }

    public function createReturnConfirmation(Borrowing $borrowing): ?Notification
    {
        if (! $borrowing->notify_by_email) {
            return null;
        }

        return Notification::create([
            'borrowing_id' => $borrowing->id,
            'type' => NotificationType::ReturnConfirmed,
            'channel' => NotificationChannel::Email,
            'scheduled_at' => now(),
            'status' => NotificationStatus::Pending,
        ]);
    }

    public function failPendingNotifications(Borrowing $borrowing): void
    {
        $borrowing->notifications()
            ->where('status', NotificationStatus::Pending->value)
            ->whereIn('type', [NotificationType::Reminder->value, NotificationType::Overdue->value])
            ->update(['status' => NotificationStatus::Failed->value]);
    }

    public function renderMessage(Notification $notification): string
    {
        $notification->loadMissing('borrowing.user', 'borrowing.bookCopy.book', 'borrowing.library');

        $template = NotificationDictionary::whereKey($notification->type->value)->value('message')
            ?? 'Értesítés a kölcsönzésről.';

        $borrowing = $notification->borrowing;
        $user = $borrowing?->user;
        $book = $borrowing?->bookCopy?->book;

        return str_replace(
            ['{name}', '{title}', '{due_date}', '{library}', '{returned_at}'],
            [
                $user ? trim($user->first_name.' '.$user->last_name) : '',
                $book?->title ?? '',
                $borrowing?->due_date?->toDateString() ?? '',
                $borrowing?->library?->name ?? '',
                $borrowing?->returned_at?->toDateString() ?? now()->toDateString(),
            ],
            $template,
        );
    }

    public function send(Notification $notification): bool
    {
        if ($notification->channel !== NotificationChannel::Email) {
            $notification->update(['status' => NotificationStatus::Failed]);

            return false;
        }

        $notification->loadMissing('borrowing.user');
        $recipient = $notification->borrowing?->user?->email;

        if (! $recipient) {
            $notification->update(['status' => NotificationStatus::Failed]);

            return false;
        }

        try {
            Mail::raw($this->renderMessage($notification), function ($message) use ($recipient): void {
                $message->to($recipient)->subject('Könyvtári értesítés');
            });

            $notification->update([
                'sent_at' => now(),
                'status' => NotificationStatus::Sent,
            ]);

            return true;
        } catch (\Throwable) {
            $notification->update(['status' => NotificationStatus::Failed]);

            return false;
        }
    }
}
