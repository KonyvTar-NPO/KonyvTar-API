<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BorrowingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sync_version' => $this->sync_version,
            'inventory_code' => $this->inventory_code,
            'user_id' => $this->user_id,
            'library_id' => $this->library_id,
            'librarian_id' => $this->librarian_id,
            'borrowed_at' => $this->borrowed_at?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'returned_at' => $this->returned_at?->toDateString(),
            'status' => $this->status?->value,
            'notify_by_email' => (bool) $this->notify_by_email,
            'is_overdue' => $this->isOverdue(),
            'user' => new UserResource($this->whenLoaded('user')),
            'library' => new LibraryResource($this->whenLoaded('library')),
            'librarian' => new UserResource($this->whenLoaded('librarian')),
            'book_copy' => new BookCopyResource($this->whenLoaded('bookCopy')),
            'book' => $this->when(
                $this->relationLoaded('bookCopy') && $this->bookCopy->relationLoaded('book'),
                fn () => new BookResource($this->bookCopy->book),
            ),
            'notifications' => NotificationResource::collection($this->whenLoaded('notifications')),
            'notifications_count' => $this->whenCounted('notifications'),
        ];
    }
}
