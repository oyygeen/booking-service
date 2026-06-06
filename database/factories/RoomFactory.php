<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Room ' . $this->faker->unique()->numberBetween(1, 100),
            'capacity' => $this->faker->randomElement([2, 4, 6, 12]),
            'is_active' => true,
            'work_from' => $this->faker->randomElement(['08:00:00', '09:00:00', '10:00:00']),
            'work_to' => $this->faker->randomElement(['18:00:00', '20:00:00', '22:00:00']),
            'slot_step_minutes' => $this->faker->randomElement([30, 60]),
        ];
    }
}
