<?php

namespace App\Services\Notification\Strategies;

use App\Jobs\SendTelegramNotificationJob;
use App\Models\User;
use App\Services\Notification\Contracts\NotificationStrategyInterface;

class TelegramNotificationStrategy implements NotificationStrategyInterface
{
    public function canSend(User $user): bool
    {
        if (empty($user->telegram_id)) {
            return false;
        }

        return true;
    }

    public function queue(int $userId, int $bookingId): void
    {
        SendTelegramNotificationJob::dispatch($userId, $bookingId);
    }
}
