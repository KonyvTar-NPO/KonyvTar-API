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
            'author_id' => $this->author_id,
            'publisher_id' => $this->publisher_id,
            'publication_year' => $this->publication_year,
            'genre' => $this->genre,
            'created_at' => $this->created_at?->toIso8601String(),
            'author' => new AuthorResource($this->whenLoaded('author')),
            'publisher' => new PublisherResource($this->whenLoaded('publisher')),
            'authors' => AuthorResource::collection($this->whenLoaded('authors')),
            'copies' => BookCopyResource::collection($this->whenLoaded('copies')),
            'copies_count' => $this->whenCounted('copies'),
            'available_copies_count' => $this->whenCounted('availableCopies'),
        ];
    }
}
