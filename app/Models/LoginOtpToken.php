<?php

namespace App\Models;

use Database\Factories\LoginOtpTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'login_otp_tokens', key: 'user_id', keyType: 'string', incrementing: false, timestamps: false)]
#[Fillable(['user_id', 'token', 'used', 'expires_at', 'created_at'])]
class LoginOtpToken extends Model
{
    /** @use HasFactory<LoginOtpTokenFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
