<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SlotResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'started_at' => $this->resource->startedAt,
            'ended_at' => $this->resource->endedAt,
            'status' => $this->resource->status,
        ];
    }
}
