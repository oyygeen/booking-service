<?php

namespace App\Listeners;

use App\Events\BookingConfirmedEvent;
use App\Models\User;
use App\Services\Notification\NotificationManager;

class SendBookingNotificationListener
{
    /**
     * Create the event listener.
     */
    public function __construct(
        private NotificationManager $notificationManager
    ) {}

    /**
     * Handle the event.
     */
    public function handle(BookingConfirmedEvent $event): void
    {
        $booking = $event->booking;
        $user = User::find($booking->user_id);

        if (!$user) {
            return;
        }

        $this->notificationManager->sendBookingConfirmation($user, $booking);
    }
}
