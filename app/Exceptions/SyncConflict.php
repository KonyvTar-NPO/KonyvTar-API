<?php

namespace App\Exceptions;

use RuntimeException;

class SyncConflict extends RuntimeException
{
    public function __construct(public readonly int $currentVersion) {}
}
