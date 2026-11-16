<?php

namespace App\Enums;

enum BookCondition: string
{
    case Good = 'good';
    case Damaged = 'damaged';
    case Unusable = 'unusable';

    public function isBorrowable(): bool
    {
        return $this !== self::Unusable;
    }
}
