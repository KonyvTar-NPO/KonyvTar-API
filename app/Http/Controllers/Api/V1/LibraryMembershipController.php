<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMembershipRequest;
use App\Http\Requests\UpdateMembershipRequest;
use App\Http\Resources\LibraryMembershipResource;
use App\Models\Borrowing;
use App\Models\Library;
use App\Models\LibraryMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class LibraryMembershipController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();

        $query = LibraryMembership::query()->with(['user', 'library']);

        if ($actor->isStaff()) {
            $query->whereIn('library_id', $actor->managedLibraries()->pluck('libraries.id'));
        } else {
            $query->where('user_id', $actor->id);
        }

        $query->when($request->filled('user_id'), fn (Builder $query) => $query->where('user_id', (string) $request->string('user_id')));
        $query->when($request->filled('library_id'), fn (Builder $query) => $query->where('library_id', (string) $request->string('library_id')));
        $query->when($request->filled('role'), fn (Builder $query) => $query->where('role', (string) $request->string('role')));

        return LibraryMembershipResource::collection(
            $query->latest('created_at')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreMembershipRequest $request): JsonResponse
    {
        $this->authorize('create', LibraryMembership::class);

        $data = $request->validated();
        $actor = $request->user();

        $library = Library::findOrFail($data['library_id']);
        $target = isset($data['user_id'])
            ? User::findOrFail($data['user_id'])
            : $actor;

        $canManage = $actor->managesLibrary($library->id);

        if ($target->id !== $actor->id && ! $canManage) {
            abort(403, 'You may only create a membership for yourself.');
        }

        if (LibraryMembership::where('user_id', $target->id)->where('library_id', $library->id)->exists()) {
            throw ValidationException::withMessages([
                'library_id' => 'This user already has a membership in this library.',
            ]);
        }

        $membership = LibraryMembership::create([
            'user_id' => $target->id,
            'library_id' => $library->id,
            'role' => $actor->hasRoleInLibrary($library->id, UserRole::Admin)
                ? ($data['role'] ?? UserRole::User)
                : UserRole::User,
        ]);

        return response()->json([
            'message' => 'Membership created.',
            'data' => new LibraryMembershipResource($membership->load(['user', 'library'])),
        ], 201);
    }

    public function show(LibraryMembership $membership): LibraryMembershipResource
    {
        $this->authorize('view', $membership);

        return new LibraryMembershipResource($membership->load(['user', 'library']));
    }

    public function update(UpdateMembershipRequest $request, LibraryMembership $membership): LibraryMembershipResource
    {
        $this->authorize('update', $membership);

        $role = UserRole::from($request->validated('role'));
        if ($role !== UserRole::User && ! $request->user()->hasRoleInLibrary($membership->library_id, UserRole::Admin)) {
            abort(403, 'Only library administrators may assign staff roles.');
        }
        $membership->update(['role' => $role]);

        return new LibraryMembershipResource($membership->fresh(['user', 'library']));
    }

    public function destroy(LibraryMembership $membership): JsonResponse|Response
    {
        $this->authorize('delete', $membership);

        $hasOpenBorrowing = Borrowing::query()
            ->where('user_id', $membership->user_id)
            ->where('library_id', $membership->library_id)
            ->open()
            ->exists();

        if ($hasOpenBorrowing) {
            return response()->json([
                'message' => 'This membership cannot be removed while the reader has open borrowings in the library.',
            ], 409);
        }

        $membership->delete();

        return response()->noContent();
    }
}
