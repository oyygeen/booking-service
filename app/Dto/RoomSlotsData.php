<?php

namespace App\Dto;

readonly class RoomSlotsData
{
    public function __construct(
        public int $roomId,
        public array $slots
    ) {}
}
