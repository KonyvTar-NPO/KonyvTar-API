<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLibraryRequest;
use App\Http\Requests\UpdateLibraryRequest;
use App\Http\Resources\LibraryResource;
use App\Models\Library;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class LibraryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Library::query()
            ->with('adminUser')
            ->withCount(['memberships', 'bookCopies', 'borrowings']);

        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $search = '%'.(string) $request->string('search').'%';
            $query->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', $search)
                    ->orWhere('address', 'like', $search);
            });
        });

        return LibraryResource::collection(
            $query->orderBy('name')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreLibraryRequest $request): JsonResponse
    {
        $this->authorize('create', Library::class);

        $data = $request->validated();
        $data['qr_code_token'] ??= Str::random(48);

        $library = Library::create($data);

        return response()->json([
            'message' => 'Library created.',
            'data' => new LibraryResource($library->loadCount(['memberships', 'bookCopies', 'borrowings'])),
        ], 201);
    }

    public function show(Request $request, Library $library): LibraryResource
    {
        $library->load('adminUser')->loadCount(['memberships', 'bookCopies', 'borrowings']);

        return new LibraryResource($library);
    }

    public function showByQrCode(string $qrCodeToken): LibraryResource
    {
        $library = Library::where('qr_code_token', $qrCodeToken)
            ->with('adminUser')
            ->withCount(['memberships', 'bookCopies', 'borrowings'])
            ->firstOrFail();

        return new LibraryResource($library);
    }

    public function update(UpdateLibraryRequest $request, Library $library): LibraryResource
    {
        $this->authorize('update', $library);

        $library->update($request->validated());

        return new LibraryResource($library->fresh()->loadCount(['memberships', 'bookCopies', 'borrowings']));
    }

    public function destroy(Library $library): JsonResponse|Response
    {
        $this->authorize('delete', $library);

        if ($library->bookCopies()->exists() || $library->borrowings()->exists()) {
            return response()->json([
                'message' => 'This library cannot be deleted while it has book copies or borrowings.',
            ], 409);
        }

        $library->delete();

        return response()->noContent();
    }

    public function regenerateQrCode(Library $library): LibraryResource
    {
        $this->authorize('update', $library);

        $library->update(['qr_code_token' => Str::random(48)]);

        return new LibraryResource($library->fresh()->loadCount(['memberships', 'bookCopies', 'borrowings']));
    }
}
