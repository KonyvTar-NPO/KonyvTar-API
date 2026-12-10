<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class BookController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Book::query()
            ->with(['author', 'publisher', 'genres'])
            ->withCount(['copies', 'availableCopies']);

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $search = '%'.(string) $request->string('search').'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('title', 'like', $search)
                    ->orWhere('isbn', 'like', $search);
            });
        });

        $query->when($request->filled('author_id'), fn (Builder $query) => $query->whereHas('authors', fn (Builder $authors) => $authors->whereKey($request->integer('author_id'))));
        $query->when($request->filled('publisher_id'), fn (Builder $query) => $query->where('publisher_id', (string) $request->string('publisher_id')));
        $query->when($request->filled('genre_id'), fn (Builder $query) => $query->whereHas('genres', fn (Builder $genres) => $genres->whereKey($request->integer('genre_id'))));
        $query->when($request->filled('publication_year'), fn (Builder $query) => $query->where('publication_year', $request->integer('publication_year')));

        $query->when($request->filled('available_library_id'), function (Builder $query) use ($request): void {
            $query->whereHas('copies', function (Builder $query) use ($request): void {
                $query->where('library_id', (string) $request->string('available_library_id'))
                    ->where('book_status', BookStatus::Available->value);
            });
        });

        $sort = in_array($request->query('sort'), ['title', 'publication_year', 'created_at'], true)
            ? $request->query('sort')
            : 'title';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        return BookResource::collection(
            $query->orderBy($sort, $direction)->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $this->authorize('create', Book::class);

        $data = $request->validated();
        $authorIds = $data['author_ids'] ?? [];
        $genreIds = $data['genre_ids'] ?? (isset($data['genre_id']) ? [$data['genre_id']] : []);

        if ($authorIds === [] && isset($data['author_id'])) {
            $authorIds = [$data['author_id']];
        }

        if ($authorIds !== []) {
            $data['author_id'] = $authorIds[0];
        }

        unset($data['author_ids']);
        unset($data['genre_id'], $data['genre_ids']);

        $book = Book::create($data);
        $book->authors()->sync($authorIds);
        $book->genres()->sync($genreIds);

        return response()->json([
            'message' => 'Book created.',
            'data' => new BookResource($book->load(['author', 'publisher', 'genres', 'authors'])->loadCount(['copies', 'availableCopies'])),
        ], 201);
    }

    public function show(Book $book): BookResource
    {
        return new BookResource(
            $book->load(['author', 'publisher', 'genres', 'authors', 'copies.library'])
                ->loadCount(['copies', 'availableCopies']),
        );
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        $this->authorize('update', $book);

        $data = $request->validated();
        $authorIds = $data['author_ids'] ?? null;
        $genreIds = $data['genre_ids'] ?? (array_key_exists('genre_id', $data) ? [$data['genre_id']] : null);

        unset($data['author_ids']);
        unset($data['genre_id'], $data['genre_ids']);
        if ($authorIds !== null) {
            $data['author_id'] = $authorIds[0] ?? null;
        }

        $book->update($data);

        if ($authorIds !== null) {
            $book->authors()->sync($authorIds);
        } elseif (isset($data['author_id'])) {
            $book->authors()->syncWithoutDetaching([$data['author_id']]);
        }
        if ($genreIds !== null) {
            $book->genres()->sync($genreIds);
        }

        return new BookResource(
            $book->fresh()->load(['author', 'publisher', 'genres', 'authors'])->loadCount(['copies', 'availableCopies']),
        );
    }

    public function destroy(Book $book): Response
    {
        $this->authorize('delete', $book);

        if ($book->copies()->exists()) {
            throw ValidationException::withMessages([
                'book' => 'This book cannot be deleted while it has copies.',
            ]);
        }

        $book->delete();

        return response()->noContent();
    }
}
