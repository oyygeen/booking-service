<?php

namespace App\Actions;

use App\Dto\CreateHoldData;
use App\Dto\HoldResultData;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Tasks\GenerateHoldKeyTask;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;

class CreateHoldAction
{
    public function __construct(
        private GenerateHoldKeyTask $generateHoldKeyTask
    )
    {
    }

    public function execute(CreateHoldData $data): HoldResultData
    {
        $hasConfirmedBooking = Booking::where('room_id', $data->roomId)
            ->where('status', BookingStatus::CONFIRMED)
            ->where(function ($query) use ($data) {
                $query->where('started_at', '<', $data->endedAt)
                    ->where('ended_at', '>', $data->startedAt);
            })
            ->exists();

        if ($hasConfirmedBooking) {
            throw ValidationException::withMessages([
                'room_id' => ['The selected time has already been booked'],
            ]);
        }

        $holdData = $this->generateHoldKeyTask->run($data->roomId, $data->startedAt, $data->endedAt);
        $redisKey = $holdData['key'];
        $redisField = $holdData['field'];

        $isSet = Redis::hSetNx($redisKey, $redisField, (string) $data->userId);

        if (!$isSet) {
            throw ValidationException::withMessages([
                'room_id' => ['This slot is already taken. Please try again later'],
            ]);
        }

        $ttl = config('booking.hold_ttl', 300);
        Redis::expire($redisKey, $ttl);

        return new HoldResultData(
            redisKey: $redisKey,
            redisField: $redisField,
            ttl: $ttl
        );
    }
}
