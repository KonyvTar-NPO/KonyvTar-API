<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenreResource;
use App\Models\Genre;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GenreController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Genre::query()->withCount('books');
        $query->when($request->filled('search'), function (Builder $query) use ($request): void {
            $query->where('genre', 'like', '%'.(string) $request->string('search').'%');
        });

        return GenreResource::collection($query->orderBy('genre')->paginate($this->perPage($request))->withQueryString());
    }
}
