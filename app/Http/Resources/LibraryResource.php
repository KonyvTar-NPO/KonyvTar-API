<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'qr_code_token' => $this->qr_code_token,
            'admin_user_id' => $this->admin_user_id,
            'admin_user' => new UserResource($this->whenLoaded('adminUser')),
            'memberships' => LibraryMembershipResource::collection($this->whenLoaded('memberships')),
            'book_copies' => BookCopyResource::collection($this->whenLoaded('bookCopies')),
            'memberships_count' => $this->whenCounted('memberships'),
            'book_copies_count' => $this->whenCounted('bookCopies'),
            'borrowings_count' => $this->whenCounted('borrowings'),
        ];
    }
}
