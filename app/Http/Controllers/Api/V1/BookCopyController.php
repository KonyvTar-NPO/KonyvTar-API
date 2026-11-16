<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookCopyRequest;
use App\Http\Requests\UpdateBookCopyRequest;
use App\Http\Resources\BookCopyResource;
use App\Models\BookCopy;
use App\Models\Library;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class BookCopyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = BookCopy::query()
            ->with(['book', 'library'])
            ->withCount('borrowings');

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $search = '%'.(string) $request->string('search').'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('inventory_code', 'like', $search)
                    ->orWhere('isbn', 'like', $search);
            });
        });

        $query->when($request->filled('library_id'), fn (Builder $query) => $query->where('library_id', (string) $request->string('library_id')));
        $query->when($request->filled('isbn'), fn (Builder $query) => $query->where('isbn', (string) $request->string('isbn')));
        $query->when($request->filled('book_status'), fn (Builder $query) => $query->where('book_status', (string) $request->string('book_status')));
        $query->when($request->filled('book_condition'), fn (Builder $query) => $query->where('book_condition', (string) $request->string('book_condition')));

        return BookCopyResource::collection(
            $query->orderBy('inventory_code')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreBookCopyRequest $request): JsonResponse
    {
        $library = Library::findOrFail($request->validated('library_id'));

        $this->authorize('create', [BookCopy::class, $library]);

        $copy = BookCopy::create($request->validated());

        return response()->json([
            'message' => 'Book copy created.',
            'data' => new BookCopyResource($copy->load(['book', 'library'])),
        ], 201);
    }

    public function show(BookCopy $copy): BookCopyResource
    {
        return new BookCopyResource(
            $copy->load(['book', 'library', 'activeBorrowing.user', 'borrowings.user'])
                ->loadCount('borrowings'),
        );
    }

    public function update(UpdateBookCopyRequest $request, BookCopy $copy): BookCopyResource
    {
        $this->authorize('update', $copy);

        $data = $request->validated();

        if (isset($data['library_id']) && $data['library_id'] !== $copy->library_id) {
            $this->authorize('create', [BookCopy::class, Library::findOrFail($data['library_id'])]);

            if ($copy->borrowings()->open()->exists()) {
                throw ValidationException::withMessages([
                    'library_id' => 'A copy with an open borrowing cannot be moved to another library.',
                ]);
            }
        }

        if (
            isset($data['inventory_code'])
            && $data['inventory_code'] !== $copy->inventory_code
            && $copy->borrowings()->exists()
        ) {
            throw ValidationException::withMessages([
                'inventory_code' => 'The inventory code cannot be changed while the copy has borrowing history.',
            ]);
        }

        $copy->update($data);

        return new BookCopyResource($copy->fresh()->load(['book', 'library'])->loadCount('borrowings'));
    }

    public function destroy(BookCopy $copy): Response
    {
        $this->authorize('delete', $copy);

        if ($copy->borrowings()->exists()) {
            throw ValidationException::withMessages([
                'copy' => 'This copy cannot be deleted while it has borrowing history.',
            ]);
        }

        $copy->delete();

        return response()->noContent();
    }
}
