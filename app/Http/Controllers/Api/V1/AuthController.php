<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\ApiSessionResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'] ?? null,
            'password_hash' => Hash::make($data['password']),
            'status' => UserStatus::Active,
            'gdpr_accepted' => true,
            'gdpr_accepted_at' => now(),
        ]);

        $token = $user->createApiSessionToken($request)->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('memberships.library')),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $user->status->isActive()) {
            abort(403, 'This account is not active.');
        }

        $token = $user->createApiSessionToken($request, $data['device_name'] ?? 'api', $data['remember_me'] ?? false)->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('memberships.library')),
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource(
            $request->user()->load('memberships.library', 'managedLibraries'),
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $tokenId = $request->user()->currentAccessToken()?->getKey();
        if ($tokenId !== null) {
            $request->user()->sessions()->whereKey($tokenId)->delete();
            $request->user()->currentAccessToken()?->delete();
        }

        return response()->json(['message' => 'Logged out.']);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->sessions()->delete();
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'All sessions have been revoked.']);
    }

    public function sessions(Request $request): AnonymousResourceCollection
    {
        return ApiSessionResource::collection(
            $request->user()->sessions()->where('expires_at', '>', now())->latest('created_at')->get(),
        );
    }

    public function revokeSession(Request $request, string $session): JsonResponse
    {
        $apiSession = $request->user()->sessions()->whereKey($session)->firstOrFail();
        $request->user()->tokens()->whereKey($apiSession->token)->delete();
        $apiSession->delete();

        return response()->json(['message' => 'Session revoked.']);
    }
}
