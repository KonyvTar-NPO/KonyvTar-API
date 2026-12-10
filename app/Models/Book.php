<?php

namespace App\Models;

use App\Enums\BookStatus;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Table(name: 'books', key: 'isbn', keyType: 'string', incrementing: false, timestamps: true)]
#[RouteKey('isbn')]
#[Fillable(['isbn', 'title', 'author_id', 'publisher_id', 'publication_year'])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (Book $book): void {
            $book->sync_version++;
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'sync_version' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    /**
     * @return BelongsTo<Publisher, $this>
     */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class, 'genres_books', 'isbn', 'genre_id', 'isbn', 'id');
    }

    /**
     * @return BelongsToMany<Author, $this>
     */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'authors_books', 'book_isbn', 'author_id');
    }

    /**
     * @return HasMany<BookCopy, $this>
     */
    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class, 'isbn', 'isbn');
    }

    /**
     * @return HasMany<BookCopy, $this>
     */
    public function availableCopies(): HasMany
    {
        return $this->copies()->where('book_status', BookStatus::Available->value);
    }

    /**
     * @return HasManyThrough<Borrowing, BookCopy, $this>
     */
    public function borrowings(): HasManyThrough
    {
        return $this->hasManyThrough(
            Borrowing::class,
            BookCopy::class,
            'isbn',
            'inventory_code',
            'isbn',
            'inventory_code',
        );
    }
}
