<?php

namespace App\Services;

use App\Enums\BookStatus;
use App\Enums\BorrowingStatus;
use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\LibraryMembership;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowingService
{
    public const DEFAULT_LOAN_DAYS = 21;

    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Borrowing
    {
        return DB::transaction(function () use ($data, $actor): Borrowing {
            $copy = BookCopy::with('book')->lockForUpdate()->find($data['inventory_code']);

            if (! $copy) {
                throw ValidationException::withMessages([
                    'inventory_code' => 'The selected inventory code is invalid.',
                ]);
            }

            $reader = $this->resolveReader($data['user_id'] ?? null, $actor);

            $this->ensureReaderCanBorrow($reader, $copy);

            $borrowedAt = isset($data['borrowed_at'])
                ? Carbon::parse($data['borrowed_at'])->startOfDay()
                : today();

            $dueDate = isset($data['due_date'])
                ? Carbon::parse($data['due_date'])->startOfDay()
                : $borrowedAt->copy()->addDays(self::DEFAULT_LOAN_DAYS);

            if ($dueDate->lessThan($borrowedAt)) {
                throw ValidationException::withMessages([
                    'due_date' => 'The due date must be after or equal to the borrowing date.',
                ]);
            }

            $borrowing = Borrowing::create([
                'inventory_code' => $copy->inventory_code,
                'user_id' => $reader->id,
                'library_id' => $copy->library_id,
                'librarian_id' => $actor->isStaff() ? $actor->id : null,
                'borrowed_at' => $borrowedAt,
                'due_date' => $dueDate,
                'status' => BorrowingStatus::Active,
                'notify_by_email' => $data['notify_by_email'] ?? true,
            ]);

            $copy->update(['book_status' => BookStatus::Borrowed]);

            $this->notifications->scheduleForBorrowing($borrowing);

            return $borrowing->load(['user', 'library', 'librarian', 'bookCopy.book', 'notifications'])->loadCount('notifications');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function returnBook(Borrowing $borrowing, array $data): Borrowing
    {
        return DB::transaction(function () use ($borrowing, $data): Borrowing {
            $borrowing = Borrowing::lockForUpdate()->findOrFail($borrowing->id);

            if (! $borrowing->isOpen()) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Only an active or overdue borrowing can be returned.',
                ]);
            }

            $returnedAt = isset($data['returned_at'])
                ? Carbon::parse($data['returned_at'])->startOfDay()
                : today();

            if ($returnedAt->lessThan($borrowing->borrowed_at)) {
                throw ValidationException::withMessages([
                    'returned_at' => 'The return date must be after or equal to the borrowing date.',
                ]);
            }

            $copy = BookCopy::lockForUpdate()->findOrFail($borrowing->inventory_code);

            if (isset($data['book_condition'])) {
                $copy->book_condition = $data['book_condition'];
            }

            $borrowing->update([
                'returned_at' => $returnedAt,
                'status' => BorrowingStatus::Returned,
            ]);

            $copy->book_status = $copy->book_condition->isBorrowable()
                ? BookStatus::Available
                : BookStatus::Unavailable;
            $copy->save();

            $this->notifications->failPendingNotifications($borrowing);
            $this->notifications->createReturnConfirmation($borrowing);

            return $borrowing->fresh(['user', 'library', 'librarian', 'bookCopy.book', 'notifications']);
        });
    }

    public function markLost(Borrowing $borrowing): Borrowing
    {
        return DB::transaction(function () use ($borrowing): Borrowing {
            $borrowing = Borrowing::lockForUpdate()->findOrFail($borrowing->id);

            if (! $borrowing->isOpen()) {
                throw ValidationException::withMessages([
                    'borrowing' => 'Only an active or overdue borrowing can be marked as lost.',
                ]);
            }

            $borrowing->update(['status' => BorrowingStatus::Lost]);

            BookCopy::whereKey($borrowing->inventory_code)->update([
                'book_status' => BookStatus::Unavailable->value,
                'sync_version' => DB::raw('sync_version + 1'),
            ]);

            $this->notifications->failPendingNotifications($borrowing);

            return $borrowing->fresh(['user', 'library', 'librarian', 'bookCopy.book', 'notifications']);
        });
    }

    public function delete(Borrowing $borrowing): void
    {
        DB::transaction(function () use ($borrowing): void {
            if ($borrowing->isOpen()) {
                $copy = BookCopy::lockForUpdate()->find($borrowing->inventory_code);

                if ($copy) {
                    $copy->update([
                        'book_status' => $copy->book_condition->isBorrowable()
                            ? BookStatus::Available
                            : BookStatus::Unavailable,
                    ]);
                }
            }

            $borrowing->delete();
        });
    }

    public function syncOverdue(): int
    {
        return Borrowing::query()
            ->where('status', BorrowingStatus::Active->value)
            ->whereDate('due_date', '<', today())
            ->update([
                'status' => BorrowingStatus::Overdue->value,
                'sync_version' => DB::raw('sync_version + 1'),
            ]);
    }

    private function resolveReader(?string $userId, User $actor): User
    {
        if ($actor->role === UserRole::User) {
            if ($userId !== null && $userId !== $actor->id) {
                throw ValidationException::withMessages([
                    'user_id' => 'Readers may only borrow books for themselves.',
                ]);
            }

            return $actor;
        }

        return $userId
            ? User::findOrFail($userId)
            : $actor;
    }

    private function ensureReaderCanBorrow(User $reader, BookCopy $copy): void
    {
        if (! $reader->status->isActive()) {
            throw ValidationException::withMessages([
                'user_id' => 'This reader account is not active.',
            ]);
        }

        $hasMembership = LibraryMembership::query()
            ->where('user_id', $reader->id)
            ->where('library_id', $copy->library_id)
            ->where('status', MembershipStatus::Active->value)
            ->exists();

        if (! $hasMembership) {
            throw ValidationException::withMessages([
                'user_id' => 'This reader is not an active member of the library.',
            ]);
        }

        if (! $copy->isAvailable()) {
            throw ValidationException::withMessages([
                'inventory_code' => 'This copy is not available for borrowing.',
            ]);
        }

        $alreadyBorrowed = Borrowing::query()
            ->where('inventory_code', $copy->inventory_code)
            ->open()
            ->exists();

        if ($alreadyBorrowed) {
            throw ValidationException::withMessages([
                'inventory_code' => 'This copy already has an open borrowing.',
            ]);
        }
    }
}
