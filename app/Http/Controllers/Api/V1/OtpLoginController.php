<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RequestOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\LoginOtpToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OtpLoginController extends Controller
{
    public function request(RequestOtpRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || in_array($user->status, [UserStatus::Banned, UserStatus::Inactive], true)) {
            return response()->json([
                'message' => 'If the e-mail address belongs to an account, a login code has been sent.',
            ], 202);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        LoginOtpToken::updateOrCreate(
            ['user_id' => $user->id],
            [
                'token' => Hash::make($code),
                'used' => false,
                'expires_at' => now()->addMinutes(10),
                'created_at' => now(),
            ],
        );

        Mail::raw(
            "A belépési kódod: {$code}. A kód 10 percig érvényes.",
            fn ($message) => $message->to($user->email)->subject('Könyvtár belépési kód'),
        );

        $payload = [
            'message' => 'If the e-mail address belongs to an account, a login code has been sent.',
        ];

        if (app()->environment(['local', 'testing'])) {
            $payload['debug_code'] = $code;
        }

        return response()->json($payload, 202);
    }

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'code' => 'The login code is invalid or has expired.',
            ]);
        }

        $otp = LoginOtpToken::where('user_id', $user->id)->first();

        if (! $otp || $otp->used || $otp->expires_at->isPast() || ! Hash::check($data['code'], $otp->token)) {
            throw ValidationException::withMessages([
                'code' => 'The login code is invalid or has expired.',
            ]);
        }

        if ($user->status === UserStatus::Pending) {
            $user->update(['status' => UserStatus::Active]);
        } elseif (! $user->status->isActive()) {
            abort(403, 'This account is not active.');
        }

        $otp->update(['used' => true]);

        $token = $user->createApiSessionToken($request, $data['device_name'] ?? 'api', $data['remember_me'] ?? false)->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('memberships.library')),
        ]);
    }
}
