<?php

namespace App\Console\Commands;

use App\Services\BookingScheduleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:start-stays')]
#[Description('Start the confirmed stays that reached their check in (RN-17)')]
class StartStays extends Command
{
    public function handle(BookingScheduleService $schedule): int
    {
        $this->info($schedule->startStays().' stay(s) started.');

        return self::SUCCESS;
    }
}
