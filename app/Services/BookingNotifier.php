<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingNotification;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * RF-26 and RF-30: sends the notifications of a booking once its change is committed. A failure
 * to send, such as an unreachable SMTP server, never undoes the operation nor the notification
 * already stored inside the system.
 */
class BookingNotifier
{
    /**
     * @param  'pet_owner'|'host'|'both'  $to
     */
    public function notify(Booking $booking, BookingNotification $notification, string $to): void
    {
        DB::afterCommit(function () use ($booking, $notification, $to): void {
            $booking->loadMissing(['petOwner', 'host', 'listing']);

            $recipients = match ($to) {
                'pet_owner' => [$booking->petOwner],
                'host' => [$booking->host],
                'both' => [$booking->petOwner, $booking->host],
            };

            foreach ($recipients as $user) {
                $this->send($user, $notification);
            }
        });
    }

    private function send(User $user, BookingNotification $notification): void
    {
        // An anonymized account has no address and no one to read it (RF-05).
        if ($user->anonymized_at !== null) {
            return;
        }

        try {
            $user->notify($notification);
        } catch (Throwable $failure) {
            report($failure);
        }
    }
}
