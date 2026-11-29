<?php

namespace App\Http\Resources;

use App\Models\AuthSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuthSession */
class AuthSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->device_name,
            'last_used_at' => $this->last_used_at?->toIso8601String(),
            'expires_at' => $this->refresh_expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'current' => (bool) ($this->resource->is_current ?? false),
        ];
    }
}
