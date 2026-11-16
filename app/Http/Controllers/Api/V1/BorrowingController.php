<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReturnBorrowingRequest;
use App\Http\Requests\StoreBorrowingRequest;
use App\Http\Requests\UpdateBorrowingRequest;
use App\Http\Resources\BorrowingResource;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Services\BorrowingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BorrowingController extends Controller
{
    public function __construct(private readonly BorrowingService $borrowings) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();

        $query = Borrowing::query()
            ->with(['user', 'library', 'librarian', 'bookCopy.book'])
            ->withCount('notifications');

        if ($actor->isLibrarian()) {
            $query->whereIn('library_id', $actor->managedLibraries()->pluck('id'));
        } elseif (! $actor->isAdmin()) {
            $query->where('user_id', $actor->id);
        }

        $query->when($request->filled('status'), fn (Builder $query) => $query->where('status', (string) $request->string('status')));
        $query->when($request->filled('user_id'), fn (Builder $query) => $query->where('user_id', (string) $request->string('user_id')));
        $query->when($request->filled('library_id'), fn (Builder $query) => $query->where('library_id', (string) $request->string('library_id')));
        $query->when($request->filled('inventory_code'), fn (Builder $query) => $query->where('inventory_code', (string) $request->string('inventory_code')));

        $query->when($request->boolean('overdue'), fn (Builder $query) => $query->overdue());
        $query->when($request->boolean('open'), fn (Builder $query) => $query->open());

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $search = '%'.(string) $request->string('search').'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('inventory_code', 'like', $search)
                    ->orWhereHas('user', function (Builder $query) use ($search): void {
                        $query->where('first_name', 'like', $search)
                            ->orWhere('last_name', 'like', $search)
                            ->orWhere('email', 'like', $search);
                    })
                    ->orWhereHas('bookCopy.book', function (Builder $query) use ($search): void {
                        $query->where('title', 'like', $search);
                    });
            });
        });

        return BorrowingResource::collection(
            $query->orderByDesc('borrowed_at')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreBorrowingRequest $request): JsonResponse
    {
        $copy = BookCopy::with('library')->findOrFail($request->validated('inventory_code'));
        $actor = $request->user();

        if ($actor->isLibrarian() && ! $actor->managesLibrary($copy->library_id)) {
            abort(403, 'You may only lend copies from the libraries you manage.');
        }

        $this->authorize('create', [Borrowing::class, $copy->library]);

        $borrowing = $this->borrowings->create($request->validated(), $actor);

        return response()->json([
            'message' => 'Borrowing created.',
            'data' => new BorrowingResource($borrowing),
        ], 201);
    }

    public function show(Borrowing $borrowing): BorrowingResource
    {
        $this->authorize('view', $borrowing);

        return new BorrowingResource(
            $borrowing->load(['user', 'library', 'librarian', 'bookCopy.book', 'notifications'])
                ->loadCount('notifications'),
        );
    }

    public function update(UpdateBorrowingRequest $request, Borrowing $borrowing): BorrowingResource
    {
        $this->authorize('update', $borrowing);

        $data = $request->validated();

        if (isset($data['due_date']) && Carbon::parse($data['due_date'])->startOfDay()->lessThan($borrowing->borrowed_at)) {
            throw ValidationException::withMessages([
                'due_date' => 'The due date must be after or equal to the borrowing date.',
            ]);
        }

        $borrowing->update($data);

        return new BorrowingResource(
            $borrowing->fresh(['user', 'library', 'librarian', 'bookCopy.book', 'notifications'])
                ->loadCount('notifications'),
        );
    }

    public function destroy(Borrowing $borrowing): Response
    {
        $this->authorize('delete', $borrowing);

        $this->borrowings->delete($borrowing);

        return response()->noContent();
    }

    public function returnBook(ReturnBorrowingRequest $request, Borrowing $borrowing): BorrowingResource
    {
        $this->authorize('returnBook', $borrowing);

        $borrowing = $this->borrowings->returnBook($borrowing, $request->validated());

        return new BorrowingResource($borrowing->loadCount('notifications'));
    }

    public function markLost(Borrowing $borrowing): BorrowingResource
    {
        $this->authorize('markLost', $borrowing);

        $borrowing = $this->borrowings->markLost($borrowing);

        return new BorrowingResource($borrowing->loadCount('notifications'));
    }
}
