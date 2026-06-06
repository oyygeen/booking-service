<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'booking_id' => $this->resource->id,
            'room_id' => $this->resource->room_id,
            'user_id' => $this->resource->user_id,
            'status' => $this->resource->status->value,
            'started_at' => $this->resource->started_at->toIso8601String(),
            'ended_at' => $this->resource->ended_at->toIso8601String(),
            'created_at' => $this->resource->created_at->toIso8601String(),
        ];
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'The booking has been successfully confirmed',
        ];
    }
}
