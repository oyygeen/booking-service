<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rooms = [
            [
                'name' => 'Room 1',
                'capacity' => 6,
                'is_active' => true,
                'work_from' => '09:00:00',
                'work_to' => '18:00:00',
                'slot_step_minutes' => '30'
            ],
            [
                'name' => 'Room 2',
                'capacity' => 4,
                'is_active' => true,
                'work_from' => '08:00:00',
                'work_to' => '20:00:00',
                'slot_step_minutes' => '60'
            ],
            [
                'name' => 'Room 3',
                'capacity' => 12,
                'is_active' => true,
                'work_from' => '00:00:00',
                'work_to' => '23:59:00',
                'slot_step_minutes' => '60'
            ],
            [
                'name' => 'Room 4',
                'capacity' => 2,
                'is_active' => true,
                'work_from' => '08:00:00',
                'work_to' => '20:00:00',
                'slot_step_minutes' => '30'
            ],
        ];

        foreach ($rooms as $roomData) {
            Room::updateOrCreate(
                ['name' => $roomData['name']],
                [
                    'capacity' => $roomData['capacity'],
                    'is_active' => $roomData['is_active'],
                    'work_from' => $roomData['work_from'],
                    'work_to' => $roomData['work_to'],
                    'slot_step_minutes' => $roomData['slot_step_minutes'],

                ]
            );
        }
    }
}
