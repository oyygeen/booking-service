<?php

namespace App\Services\Notification\Contracts;

use App\Models\User;

interface NotificationStrategyInterface
{
    public function canSend(User $user): bool;

    public function queue(int $userId, int $bookingId): void;
}
