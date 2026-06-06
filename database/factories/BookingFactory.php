<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    protected $model = Booking::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $room = Room::inRandomOrder()->first() ?? Room::factory()->create();

        $workFrom = explode(':', $room->work_from);
        $workTo = explode(':', $room->work_to);

        $startHour = (int) $workFrom[0];
        $endHour = (int) $workTo[0] - 1;

        $startedAt = $this->faker->dateTimeBetween('today', '+1 day');

        $hour = $this->faker->numberBetween($startHour, $endHour);

        $minutesGrid = [0];
        if ((int) $room->slot_step_minutes === 30) {
            $minutesGrid[] = 30;
        }
        $minute = $this->faker->randomElement($minutesGrid);

        $startedAt->setTime($hour, $minute, 0);

        $stepsCount = $this->faker->randomElement([1, 2]);
        $durationMinutes = (int) $room->slot_step_minutes * $stepsCount;

        $endedAt = (clone $startedAt)->modify('+' . $durationMinutes . ' minutes');

        $maxEndTime = (clone $startedAt)->setTime((int) $workTo[0], (int) $workTo[1], 0);

        if ($endedAt > $maxEndTime) {
            $endedAt = clone $maxEndTime;

            if ($startedAt >= $endedAt) {
                $startedAt->modify('-' . $room->slot_step_minutes . ' minutes');
            }
        }

        return [
            'room_id' => $room->id,

            'user_id' => function () {
                return User::inRandomOrder()->first()?->id ?? User::factory();
            },

            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'status' => $this->faker->randomElement(BookingStatus::cases()),
        ];
    }
}
