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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\NewAccessToken;

#[Fillable([
    'first_name',
    'last_name',
    'email',
    'phone_number',
    'password_hash',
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
        return $this->memberships()->where('role', UserRole::Admin->value)->exists();
    }

    public function isLibrarian(): bool
    {
        return $this->memberships()->where('role', UserRole::Librarian->value)->exists();
    }

    public function isStaff(): bool
    {
        return $this->memberships()->whereIn('role', [UserRole::Admin->value, UserRole::Librarian->value])->exists();
    }

    public function hasRoleInLibrary(int|string $libraryId, UserRole ...$roles): bool
    {
        return $this->memberships()->where('library_id', $libraryId)
            ->whereIn('role', array_map(static fn (UserRole $role): string => $role->value, $roles))
            ->exists();
    }

    public function managesLibrary(int|string $libraryId): bool
    {
        return $this->hasRoleInLibrary($libraryId, UserRole::Admin, UserRole::Librarian);
    }

    public function createApiSessionToken(Request $request, string $name = 'api', bool $rememberMe = false): NewAccessToken
    {
        $expiresAt = now()->addMinutes($rememberMe ? 43_200 : (int) config('session.lifetime', 120));

        return DB::transaction(function () use ($request, $name, $rememberMe, $expiresAt): NewAccessToken {
            $accessToken = $this->createToken($name, ['*'], $expiresAt);
            ApiSession::create([
                'token' => (string) $accessToken->accessToken->getKey(),
                'user_id' => $this->getKey(),
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                'remember_me' => $rememberMe,
                'expires_at' => $expiresAt,
                'created_at' => now(),
            ]);

            return $accessToken;
        });
    }

    /**
     * @return BelongsToMany<Library, $this>
     */
    public function managedLibraries(): BelongsToMany
    {
        return $this->libraries()->wherePivotIn('role', [UserRole::Admin->value, UserRole::Librarian->value]);
    }

    /**
     * @return HasMany<LibraryMembership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(LibraryMembership::class);
    }

    /**
     * @return HasMany<ApiSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ApiSession::class, 'user_id');
    }

    /**
     * @return BelongsToMany<Library, $this>
     */
    public function libraries(): BelongsToMany
    {
        return $this->belongsToMany(Library::class, 'library_memberships')
            ->withPivot(['id', 'role', 'created_at']);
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
