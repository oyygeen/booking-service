<?php

namespace App\Actions;

use App\Dto\RoomSlotsData;
use App\Dto\SlotData;
use App\Enums\SlotStatus;
use App\Models\Room;
use App\Tasks\GetActiveHoldsTask;
use App\Tasks\GetBookingsByDateTask;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class GetAvailableSlotsAction
{
    public function __construct(
        private GetBookingsByDateTask $getBookingsTask,
        private GetActiveHoldsTask $getHoldsTask
    )
    {
    }

    public function execute(int $roomId, string $dateString): RoomSlotsData
    {
        $room = Room::findOrFail($roomId);

        $startTime = Carbon::parse($dateString . ' ' . $room->work_from);
        $endTime = Carbon::parse($dateString . ' ' . $room->work_to);

        $existingBookings = $this->getBookingsTask->run($roomId, $dateString);
        $activeHolds = $this->getHoldsTask->run($roomId, $dateString);

        $slots = [];
        $step = $room->slot_step_minutes;
        $bookingThreshold = now()->addMinutes($step);

        while ($startTime->copy()->addMinutes($step)->lte($endTime)) {
            $slotStart = $startTime->copy();
            $slotEnd = $startTime->copy()->addMinutes($step);

            $status = $this->determineSlotStatus($slotStart,
                $slotEnd,
                $existingBookings,
                $activeHolds,
                $bookingThreshold);

            $slots[] = new SlotData(
                startedAt: $slotStart->format('Y-m-d H:i:s'),
                endedAt: $slotEnd->format('Y-m-d H:i:s'),
                status: $status->value
            );

            $startTime->addMinutes($step);
        }

        return new RoomSlotsData(
            roomId: $roomId,
            slots: $slots
        );
    }

    private function determineSlotStatus(
        Carbon $slotStart,
        Carbon $slotEnd,
        Collection $bookings,
        array $holds,
        Carbon $bookingThreshold
    ): SlotStatus {
        if ($slotStart->lt($bookingThreshold)) {
            return SlotStatus::UNAVAILABLE;
        }

        foreach ($bookings as $booking) {
            if ($slotStart->lt($booking->ended_at) && $slotEnd->gt($booking->started_at)) {
                return SlotStatus::BOOKED;
            }
        }

        foreach ($holds as $holdInterval => $userId) {
            $parts = explode('-', $holdInterval);
            if (count($parts) !== 2) {
                continue;
            }

            $holdStart = Carbon::parse($slotStart->format('Y-m-d') . ' ' . $parts[0]);
            $holdEnd = Carbon::parse($slotStart->format('Y-m-d') . ' ' . $parts[1]);

            if ($slotStart->lt($holdEnd) && $slotEnd->gt($holdStart)) {
                return SlotStatus::HOLD;
            }
        }

        return SlotStatus::AVAILABLE;
    }
}
