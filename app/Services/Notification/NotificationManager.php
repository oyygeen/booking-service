<?php

namespace App\Services\Notification;

use App\Models\Booking;
use App\Models\User;
use App\Services\Notification\Strategies\MailNotificationStrategy;
use App\Services\Notification\Strategies\TelegramNotificationStrategy;

class NotificationManager
{
    private array $strategies;

    public function __construct(
        TelegramNotificationStrategy $telegramStrategy,
        MailNotificationStrategy $mailStrategy
    ) {
        $this->strategies = [
            $telegramStrategy,
            $mailStrategy,
        ];
    }

    public function sendBookingConfirmation(User $user, Booking $booking): void
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->canSend($user)) {
                $strategy->queue($user->id, $booking->id);
            }
        }
    }
}
