<?php

namespace App\Dto;

use App\Http\Requests\ConfirmBookingRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

readonly class ConfirmBookingData
{
    public function __construct(
        public int $roomId,
        public int $userId,
        public CarbonInterface $startedAt,
        public CarbonInterface $endedAt,
    ) {}

    public static function fromRequest(ConfirmBookingRequest $request): self
    {
        return new self(
            roomId: (int)$request->input('room_id'),
            userId: (int)$request->input('authenticated_user_id'),
            startedAt: Carbon::parse($request->input('started_at'))->toImmutable(),
            endedAt: Carbon::parse($request->input('ended_at'))->toImmutable(),
        );
    }

    public function toArray(): array
    {
        return [
            'room_id' => $this->roomId,
            'user_id' => $this->userId,
            'started_at' => $this->startedAt,
            'ended_at' => $this->endedAt,
        ];
    }
}
