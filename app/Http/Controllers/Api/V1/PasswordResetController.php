<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || in_array($user->status, [UserStatus::Banned, UserStatus::Inactive], true)) {
            return response()->json([
                'message' => 'If the e-mail address belongs to an account, a password reset token has been sent.',
            ], 202);
        }

        $token = Str::random(64);

        PasswordResetToken::updateOrCreate(
            ['user_id' => $user->id],
            [
                'token' => Hash::make($token),
                'expires_at' => now()->addHour(),
                'used' => false,
                'created_at' => now(),
            ],
        );

        Mail::raw(
            "A jelszó-visszaállító kódod: {$token}. A kód 1 óráig érvényes.",
            fn ($message) => $message->to($user->email)->subject('Jelszó visszaállítás'),
        );

        $payload = [
            'message' => 'If the e-mail address belongs to an account, a password reset token has been sent.',
        ];

        if (app()->environment(['local', 'testing'])) {
            $payload['debug_token'] = $token;
        }

        return response()->json($payload, 202);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'token' => 'The password reset token is invalid or has expired.',
            ]);
        }

        $reset = PasswordResetToken::where('user_id', $user->id)->first();

        if (
            ! $reset
            || $reset->used
            || $reset->expires_at->isPast()
            || ! Hash::check($data['token'], $reset->token)
        ) {
            throw ValidationException::withMessages([
                'token' => 'The password reset token is invalid or has expired.',
            ]);
        }

        $user->update(['password_hash' => Hash::make($data['password'])]);
        $reset->update(['used' => true]);
        $user->sessions()->delete();
        $user->tokens()->delete();

        return response()->json(['message' => 'Password has been reset.']);
    }
}
