<?php

namespace App\Console\Commands;

use App\Services\BookingScheduleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:complete-stays')]
#[Description('Complete the stays that reached their check out (RN-17)')]
class CompleteStays extends Command
{
    public function handle(BookingScheduleService $schedule): int
    {
        $this->info($schedule->completeStays().' stay(s) completed.');

        return self::SUCCESS;
    }
}
