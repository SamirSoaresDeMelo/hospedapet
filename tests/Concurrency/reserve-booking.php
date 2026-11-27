<?php

/*
 * Worker of ConcurrentReservationTest: confirms one booking at the given instant and prints the outcome.
 */

use App\Enums\BookingStatus;
use App\Exceptions\NotEnoughSlotsException;
use App\Models\Booking;
use App\Services\CapacityService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! str_ends_with((string) DB::getDatabaseName(), '_test')) {
    exit('refusing to run outside a test database');
}

$booking = Booking::findOrFail((int) $argv[1]);

while (microtime(true) < (float) $argv[2]) {
    usleep(1000);
}

try {
    $app->make(CapacityService::class)->reserve($booking, function (Booking $locked): void {
        $locked->status = BookingStatus::Confirmed;
        $locked->save();
    });
    echo 'confirmed';
} catch (NotEnoughSlotsException) {
    echo 'refused';
}
