<?php

namespace App\Tasks;

use Illuminate\Support\Facades\Redis;

class GetActiveHoldsTask
{
    public function run(int $roomId, string $dateString): array
    {
        $holdKey = sprintf('booking:holds:room_%d:date_%s', $roomId, $dateString);

        return Redis::hGetAll($holdKey) ?: [];
    }
}
