<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'first_name',
    'last_name',
    'email',
    'phone_number',
    'password_hash',
    'role',
    'status',
    'gdpr_accepted',
    'gdpr_accepted_at',
])]
#[Hidden(['password_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'gdpr_accepted' => 'boolean',
            'gdpr_accepted_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isLibrarian(): bool
    {
        return $this->role === UserRole::Librarian;
    }

    public function isStaff(): bool
    {
        return $this->role?->isStaff() ?? false;
    }

    public function managesLibrary(string $libraryId): bool
    {
        return $this->managedLibraries()->whereKey($libraryId)->exists();
    }

    /**
     * @return HasMany<Library, $this>
     */
    public function managedLibraries(): HasMany
    {
        return $this->hasMany(Library::class, 'admin_user_id');
    }

    /**
     * @return HasMany<LibraryMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(LibraryMembership::class);
    }

    /**
     * @return BelongsToMany<Library, $this>
     */
    public function libraries(): BelongsToMany
    {
        return $this->belongsToMany(Library::class, 'library_memberships')
            ->withPivot(['id', 'status', 'created_at']);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }

    /**
     * @return HasMany<Borrowing, $this>
     */
    public function managedBorrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class, 'librarian_id');
    }

    /**
     * @return HasManyThrough<Notification, Borrowing, $this>
     */
    public function notifications(): HasManyThrough
    {
        return $this->hasManyThrough(Notification::class, Borrowing::class);
    }

    /**
     * @return HasOne<LoginOtpToken, $this>
     */
    public function loginOtpToken(): HasOne
    {
        return $this->hasOne(LoginOtpToken::class, 'user_id');
    }

    /**
     * @return HasOne<PasswordResetToken, $this>
     */
    public function passwordResetToken(): HasOne
    {
        return $this->hasOne(PasswordResetToken::class, 'user_id');
    }
}
