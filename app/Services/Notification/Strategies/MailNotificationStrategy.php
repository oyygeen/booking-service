<?php

namespace App\Services\Notification\Strategies;

use App\Jobs\SendMailNotificationJob;
use App\Models\User;
use App\Services\Notification\Contracts\NotificationStrategyInterface;

class MailNotificationStrategy implements NotificationStrategyInterface
{
    public function canSend(User $user): bool
    {
        if (empty($user->email)) {
            return false;
        }

        return true;
    }

    public function queue(int $userId, int $bookingId): void
    {
        SendMailNotificationJob::dispatch($userId, $bookingId);
    }
}
