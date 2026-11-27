<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/*
 * RNF-05 with real concurrency: several PHP processes confirm bookings for the last slot at the
 * same instant. It needs row locks and committed data, so it only runs on MySQL and recreates the
 * test database:
 *
 *   DB_CONNECTION=mysql DB_DATABASE=hospedapet_test php artisan test --testsuite=Concurrency
 */
beforeEach(function () {
    if (DB::getDriverName() !== 'mysql' || ! str_ends_with((string) DB::getDatabaseName(), '_test')) {
        $this->markTestSkipped('Requires a MySQL database whose name ends with _test.');
    }

    $this->artisan('migrate:fresh')->assertSuccessful();
});

it('gives the last slot to only one of several simultaneous confirmations', function () {
    $listing = Listing::factory()->create(['capacity' => 1]);
    $bookings = Booking::factory()->count(6)->status(BookingStatus::Accepted)->withPets(1)
        ->create(['listing_id' => $listing->id]);
    $startAt = microtime(true) + 3;

    $processes = $bookings->map(function (Booking $booking) use ($startAt): Process {
        $process = new Process(
            [PHP_BINARY, __DIR__.'/reserve-booking.php', (string) $booking->id, (string) $startAt],
            base_path(),
            ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => DB::getDatabaseName()],
        );
        $process->start();

        return $process;
    });

    $results = $processes->map(function (Process $process): string {
        $process->wait();

        return trim($process->getOutput().$process->getErrorOutput());
    });

    expect($results->countBy()->sortKeys()->all())->toBe(['confirmed' => 1, 'refused' => 5])
        ->and(Booking::where('status', BookingStatus::Confirmed)->count())->toBe(1);
});
