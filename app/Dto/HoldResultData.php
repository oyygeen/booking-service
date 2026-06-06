<?php

namespace App\Dto;

readonly class HoldResultData
{
    public function __construct(
        public string $redisKey,
        public string $redisField,
        public int $ttl
    ) {}
}
