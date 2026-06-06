<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HoldResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'redis_key' => $this->resource->redisKey,
            'redis_field' => $this->resource->redisField,
            'hold_ttl' => $this->resource->ttl,
            'expires_at' => now()->addSeconds($this->resource->ttl)->toIso8601String(),
        ];
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'The time slot was successfully reserved',
        ];
    }
}
