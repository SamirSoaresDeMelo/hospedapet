<?php

namespace App\Console\Commands;

use App\Services\BookingScheduleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:expire-requests')]
#[Description('Expire booking requests the host did not answer in time (RN-11)')]
class ExpireBookingRequests extends Command
{
    public function handle(BookingScheduleService $schedule): int
    {
        $this->info($schedule->expireRequests().' request(s) expired.');

        return self::SUCCESS;
    }
}
