<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'isbn' => $this->isbn,
            'title' => $this->title,
            'publisher_id' => $this->publisher_id,
            'publication_year' => $this->publication_year,
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
            'sync_version' => $this->sync_version,
            'created_at' => $this->created_at?->toIso8601String(),
            'publisher' => new PublisherResource($this->whenLoaded('publisher')),
            'authors' => AuthorResource::collection($this->whenLoaded('authors')),
            'copies' => BookCopyResource::collection($this->whenLoaded('copies')),
            'copies_count' => $this->whenCounted('copies'),
            'available_copies_count' => $this->whenCounted('availableCopies'),
        ];
    }
}
