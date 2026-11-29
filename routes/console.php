<?php

use Illuminate\Support\Facades\Schedule;

/*
 * RF-29 and RNF-07: the changes by time run every minute. Each routine is idempotent, and
 * withoutOverlapping keeps a slow run from starting a second copy.
 */
foreach (['bookings:expire-requests', 'bookings:expire-unpaid', 'bookings:start-stays', 'bookings:complete-stays', 'bookings:release-payments'] as $routine) {
    Schedule::command($routine)->everyMinute()->withoutOverlapping();
}
