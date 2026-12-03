<?php

namespace App\Models;

use App\Enums\BorrowingStatus;
use Database\Factories\BorrowingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'inventory_code',
    'user_id',
    'library_id',
    'librarian_id',
    'borrowed_at',
    'due_date',
    'returned_at',
    'status',
    'notify_by_email',
])]
#[WithoutTimestamps]
class Borrowing extends Model
{
    /** @use HasFactory<BorrowingFactory> */
    use HasFactory, HasUuids;

    protected static function booted(): void
    {
        static::updating(function (Borrowing $borrowing): void {
            $borrowing->sync_version++;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'borrowed_at' => 'date',
            'due_date' => 'date',
            'returned_at' => 'date',
            'status' => BorrowingStatus::class,
            'notify_by_email' => 'boolean',
            'sync_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Library, $this>
     */
    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function librarian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'librarian_id');
    }

    /**
     * @return BelongsTo<BookCopy, $this>
     */
    public function bookCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'inventory_code', 'inventory_code');
    }

    /**
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * @param  Builder<Borrowing>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', [BorrowingStatus::Active->value, BorrowingStatus::Overdue->value]);
    }

    /**
     * @param  Builder<Borrowing>  $query
     */
    public function scopeOverdue(Builder $query): void
    {
        $query->whereIn('status', [BorrowingStatus::Active->value, BorrowingStatus::Overdue->value])
            ->whereDate('due_date', '<', today());
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isOverdue(): bool
    {
        return $this->isOpen() && $this->due_date->isBefore(today());
    }
}
