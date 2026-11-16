<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->withCount('borrowings');

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $search = '%'.(string) $request->string('search').'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('first_name', 'like', $search)
                    ->orWhere('last_name', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        });

        $query->when($request->filled('role'), fn (Builder $query) => $query->where('role', (string) $request->string('role')));
        $query->when($request->filled('status'), fn (Builder $query) => $query->where('status', (string) $request->string('status')));

        return UserResource::collection(
            $query->orderByDesc('created_at')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();

        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'] ?? null,
            'password_hash' => Hash::make($data['password']),
            'role' => $data['role'] ?? UserRole::User,
            'status' => $data['status'] ?? UserStatus::Active,
            'gdpr_accepted' => $data['gdpr_accepted'] ?? false,
            'gdpr_accepted_at' => ($data['gdpr_accepted'] ?? false) ? now() : null,
        ]);

        return response()->json([
            'message' => 'User created.',
            'data' => new UserResource($user),
        ], 201);
    }

    public function show(Request $request, User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource(
            $user->load('memberships.library', 'managedLibraries', 'borrowings.library'),
        );
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $actor = $request->user();

        if (! $actor->isAdmin() && (array_key_exists('role', $data) || array_key_exists('status', $data))) {
            abort(403, 'Only administrators may change roles or statuses.');
        }

        if (isset($data['password'])) {
            $data['password_hash'] = Hash::make($data['password']);
            unset($data['password']);
        }

        if (array_key_exists('gdpr_accepted', $data)) {
            $data['gdpr_accepted_at'] = $data['gdpr_accepted']
                ? ($user->gdpr_accepted_at ?? now())
                : null;
        }

        $user->update($data);

        return new UserResource($user->fresh('memberships.library', 'managedLibraries'));
    }

    public function destroy(Request $request, User $user): JsonResponse|Response
    {
        $this->authorize('delete', $user);

        if ($request->user()->id === $user->id) {
            abort(422, 'You cannot delete your own account.');
        }

        try {
            $user->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'This user cannot be deleted while they have related borrowings.',
            ], 409);
        }

        return response()->noContent();
    }
}
