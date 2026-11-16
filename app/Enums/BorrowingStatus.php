<?php

namespace App\Enums;

enum BorrowingStatus: string
{
    case Active = 'active';
    case Returned = 'returned';
    case Overdue = 'overdue';
    case Lost = 'lost';

    public function isOpen(): bool
    {
        return $this === self::Active || $this === self::Overdue;
    }
}
