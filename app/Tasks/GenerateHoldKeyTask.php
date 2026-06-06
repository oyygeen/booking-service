<?php

namespace App\Tasks;

use Carbon\CarbonInterface;

class GenerateHoldKeyTask
{
    public function run(int $roomId, CarbonInterface $startedAt, CarbonInterface $endedAt): array
    {
        return [
            'key' => sprintf('booking:holds:room_%d:date_%s', $roomId, $startedAt->format('Y-m-d')),
            'field' => sprintf('%s-%s', $startedAt->format('H:i:s'), $endedAt->format('H:i:s')),
        ];
    }
}
