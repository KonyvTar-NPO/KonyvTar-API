<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePublisherRequest;
use App\Http\Requests\UpdatePublisherRequest;
use App\Http\Resources\PublisherResource;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class PublisherController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Publisher::query()->withCount('books');

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $query->where('name', 'like', '%'.(string) $request->string('search').'%');
        });

        return PublisherResource::collection(
            $query->orderBy('name')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StorePublisherRequest $request): JsonResponse
    {
        $this->authorize('create', Publisher::class);

        $publisher = Publisher::create($request->validated());

        return response()->json([
            'message' => 'Publisher created.',
            'data' => new PublisherResource($publisher),
        ], 201);
    }

    public function show(Publisher $publisher): PublisherResource
    {
        return new PublisherResource($publisher->load('books'));
    }

    public function update(UpdatePublisherRequest $request, Publisher $publisher): PublisherResource
    {
        $this->authorize('update', $publisher);

        $publisher->update($request->validated());

        return new PublisherResource($publisher->fresh());
    }

    public function destroy(Publisher $publisher): Response
    {
        $this->authorize('delete', $publisher);

        $publisher->delete();

        return response()->noContent();
    }
}
