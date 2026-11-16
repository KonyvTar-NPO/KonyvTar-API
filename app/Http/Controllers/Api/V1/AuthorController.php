<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Http\Resources\AuthorResource;
use App\Models\Author;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AuthorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Author::query()->withCount('books');

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $query->where('name', 'like', '%'.(string) $request->string('search').'%');
        });

        return AuthorResource::collection(
            $query->orderBy('name')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreAuthorRequest $request): JsonResponse
    {
        $this->authorize('create', Author::class);

        $author = Author::create($request->validated());

        return response()->json([
            'message' => 'Author created.',
            'data' => new AuthorResource($author),
        ], 201);
    }

    public function show(Author $author): AuthorResource
    {
        return new AuthorResource($author->load('books'));
    }

    public function update(UpdateAuthorRequest $request, Author $author): AuthorResource
    {
        $this->authorize('update', $author);

        $author->update($request->validated());

        return new AuthorResource($author->fresh());
    }

    public function destroy(Author $author): Response
    {
        $this->authorize('delete', $author);

        $author->delete();

        return response()->noContent();
    }
}
