<?php

namespace App\Tasks;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class GetBookingsByDateTask
{
    public function run(int $roomId, string $dateString): Collection
    {
        $startOfDay = Carbon::parse($dateString)->startOfDay();
        $endOfDay = Carbon::parse($dateString)->endOfDay();

        return Booking::query()
            ->where('room_id', $roomId)
            ->where('status', BookingStatus::CONFIRMED)
            ->where('started_at', '<', $endOfDay)
            ->where('ended_at', '>', $startOfDay)
            ->get();
    }
}
