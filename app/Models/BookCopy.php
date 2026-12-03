<?php

namespace App\Models;

use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Enums\BorrowingStatus;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table(name: 'book_copies', key: 'inventory_code', keyType: 'string', incrementing: false, timestamps: false)]
#[RouteKey('inventory_code')]
#[Fillable(['inventory_code', 'isbn', 'library_id', 'book_condition', 'book_status'])]
class BookCopy extends Model
{
    /** @use HasFactory<BookCopyFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (BookCopy $copy): void {
            $copy->sync_version++;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'book_condition' => BookCondition::class,
            'book_status' => BookStatus::class,
            'sync_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'isbn', 'isbn');
    }

    /**
     * @return BelongsTo<Library, $this>
     */
    public function library(): BelongsTo
    {
        return $this->belongsTo(Library::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class, 'inventory_code', 'inventory_code');
    }

    /**
     * @return HasOne<Borrowing, $this>
     */
    public function activeBorrowing(): HasOne
    {
        return $this->hasOne(Borrowing::class, 'inventory_code', 'inventory_code')
            ->whereIn('status', [BorrowingStatus::Active->value, BorrowingStatus::Overdue->value]);
    }

    public function isAvailable(): bool
    {
        return $this->book_status === BookStatus::Available
            && $this->book_condition->isBorrowable();
    }
}
