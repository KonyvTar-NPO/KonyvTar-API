<?php

namespace App\Http\Resources;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'borrowing_id' => $this->borrowing_id,
            'type' => $this->type?->value,
            'channel' => $this->channel?->value,
            'status' => $this->status?->value,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'sent_at' => $this->sent_at?->toIso8601String(),
            'message' => app(NotificationService::class)->renderMessage($this->resource),
            'borrowing' => new BorrowingResource($this->whenLoaded('borrowing')),
        ];
    }
}
