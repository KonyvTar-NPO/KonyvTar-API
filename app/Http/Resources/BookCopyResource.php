<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookCopyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'inventory_code' => $this->inventory_code,
            'isbn' => $this->isbn,
            'library_id' => $this->library_id,
            'book_condition' => $this->book_condition?->value,
            'book_status' => $this->book_status?->value,
            'sync_version' => $this->sync_version,
            'book' => new BookResource($this->whenLoaded('book')),
            'library' => new LibraryResource($this->whenLoaded('library')),
            'active_borrowing' => new BorrowingResource($this->whenLoaded('activeBorrowing')),
            'borrowings_count' => $this->whenCounted('borrowings'),
        ];
    }
}
