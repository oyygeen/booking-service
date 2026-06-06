<?php

namespace App\Dto;

readonly class SlotData
{
    public function __construct(
        public string $startedAt,
        public string $endedAt,
        public string $status
    ) {}
}
