<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->token,
            'ip_address' => $this->ip_address,
            'user_agent' => $this->user_agent,
            'remember_me' => $this->remember_me,
            'current' => (string) $request->user()?->currentAccessToken()?->getKey() === (string) $this->token,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
