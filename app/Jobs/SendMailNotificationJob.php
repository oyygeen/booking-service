<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Models\User;
use App\Services\Notification\Strategies\MailNotificationStrategy;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendMailNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 20;
    public int $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private int $userId,
        private int $bookingId
    )
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(MailNotificationStrategy $strategy): void
    {
        $user = User::find($this->userId);
        $booking = Booking::find($this->bookingId);

        if (!$user || !$booking) {
            return;
        }

        Log::info('[Email] Sending mail', [
            'email' => $user->email,
            'message' => "Room {$booking->room_id} booked from {$booking->started_at} to {$booking->ended_at}!"
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("[Queue] Email notification fail for User {$this->userId}, Booking {$this->bookingId}. Error: {$exception->getMessage()}");
    }
}
