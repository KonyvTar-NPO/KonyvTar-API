<?php

namespace App\Enums;

enum UserRole: string
{
    case User = 'user';
    case Librarian = 'librarian';
    case Admin = 'admin';

    public function isStaff(): bool
    {
        return $this === self::Librarian || $this === self::Admin;
    }
}
