<?php

namespace App\Console\Commands;

use App\Services\BookingReleaseService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bookings:release-payments')]
#[Description('Release the payments of stays ended 72 hours ago without the return confirmed (RN-18)')]
class ReleasePayments extends Command
{
    public function handle(BookingReleaseService $releases): int
    {
        $this->info($releases->releaseOverdue().' payment(s) released.');

        return self::SUCCESS;
    }
}
