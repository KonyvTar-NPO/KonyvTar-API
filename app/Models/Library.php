<?php

namespace App\Models;

use Database\Factories\LibraryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'address'])]
#[WithoutTimestamps]
class Library extends Model
{
    /** @use HasFactory<LibraryFactory> */
    use HasFactory;

    /**
     * @return HasMany<LibraryMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(LibraryMembership::class);
    }

    /**
     * @return HasMany<BookCopy, $this>
     */
    public function bookCopies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }
}
