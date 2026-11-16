<?php

namespace App\Console\Commands;

use App\Services\BorrowingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:mark-overdue-borrowings')]
#[Description('Mark active borrowings past their due date as overdue.')]
class MarkOverdueBorrowings extends Command
{
    public function handle(BorrowingService $borrowings): int
    {
        $updated = $borrowings->syncOverdue();

        $this->info("Marked {$updated} borrowing(s) as overdue.");

        return self::SUCCESS;
    }
}
