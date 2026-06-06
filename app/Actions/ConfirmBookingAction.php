<?php

namespace App\Actions;

use App\Dto\ConfirmBookingData;
use App\Enums\BookingStatus;
use App\Events\BookingConfirmedEvent;
use App\Models\Booking;
use App\Tasks\GenerateHoldKeyTask;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Validation\ValidationException;

class ConfirmBookingAction
{
    public function __construct(
        private GenerateHoldKeyTask $generateHoldKeyTask
    ) {}

    public function execute(ConfirmBookingData $data): Booking
    {
        $holdData = $this->generateHoldKeyTask->run($data->roomId, $data->startedAt, $data->endedAt);
        $redisKey = $holdData['key'];
        $redisField = $holdData['field'];

        $holdUserId = Redis::hGet($redisKey, $redisField);

        if (!$holdUserId) {
            throw ValidationException::withMessages([
                'hold' => ['The reservation hold time has expired.'],
            ]);
        }

        if ((int) $holdUserId !== $data->userId) {
            throw ValidationException::withMessages([
                'hold' => ['This slot is held by another user.'],
            ]);
        }

        $booking = DB::transaction(function () use ($data) {
            return Booking::create([
                'room_id' => $data->roomId,
                'user_id' => $data->userId,
                'started_at' => $data->startedAt,
                'ended_at' => $data->endedAt,
                'status' => BookingStatus::CONFIRMED,
            ]);
        });

        Redis::hDel($redisKey, $redisField);

        event(new BookingConfirmedEvent($booking));

        return $booking;
    }
}
