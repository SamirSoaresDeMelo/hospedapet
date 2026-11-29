<?php

namespace App\Console\Commands;

use App\Services\BookingScheduleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:expire-unpaid')]
#[Description('Expire accepted bookings not paid in time (RN-12)')]
class ExpireUnpaidBookings extends Command
{
    public function handle(BookingScheduleService $schedule): int
    {
        $this->info($schedule->expireAcceptances().' accepted booking(s) expired.');

        return self::SUCCESS;
    }
}
