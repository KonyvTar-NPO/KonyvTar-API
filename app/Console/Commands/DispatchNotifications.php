<?php

namespace App\Console\Commands;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:dispatch-notifications')]
#[Description('Send pending notifications that are due.')]
class DispatchNotifications extends Command
{
    public function handle(NotificationService $notifications): int
    {
        $sent = 0;
        $failed = 0;

        Notification::query()
            ->where('status', NotificationStatus::Pending->value)
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->chunkById(100, function ($batch) use ($notifications, &$sent, &$failed): void {
                foreach ($batch as $notification) {
                    $notifications->send($notification) ? $sent++ : $failed++;
                }
            });

        $this->info("Sent {$sent} notification(s), {$failed} failed.");

        return self::SUCCESS;
    }
}
