<?php

namespace App\Enums;

enum NotificationType: string
{
    case Reminder = 'reminder';
    case Overdue = 'overdue';
    case ReturnConfirmed = 'return_confirmed';
}
