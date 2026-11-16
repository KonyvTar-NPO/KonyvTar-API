<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => trim($this->first_name.' '.$this->last_name),
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'role' => $this->role?->value,
            'status' => $this->status?->value,
            'gdpr_accepted' => (bool) $this->gdpr_accepted,
            'gdpr_accepted_at' => $this->gdpr_accepted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'memberships' => LibraryMembershipResource::collection($this->whenLoaded('memberships')),
            'libraries' => LibraryResource::collection($this->whenLoaded('libraries')),
            'borrowings' => BorrowingResource::collection($this->whenLoaded('borrowings')),
            'managed_libraries' => LibraryResource::collection($this->whenLoaded('managedLibraries')),
            'borrowings_count' => $this->whenCounted('borrowings'),
        ];
    }
}
