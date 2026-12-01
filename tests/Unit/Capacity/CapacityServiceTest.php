<?php

use App\Enums\BookingStatus;
use App\Exceptions\NotEnoughSlotsException;
use App\Models\Booking;
use App\Models\Listing;
use App\Services\BookingCancellationService;
use App\Services\CapacityService;
use Carbon\CarbonImmutable;

function at(string $time): CarbonImmutable
{
    return CarbonImmutable::parse("2026-12-{$time}");
}

function stay(Listing $listing, string $from, string $to, int $pets = 1, BookingStatus $status = BookingStatus::Confirmed): Booking
{
    return Booking::factory()->status($status)->withPets($pets)->create([
        'listing_id' => $listing->id,
        'starts_at' => at($from),
        'ends_at' => at($to),
    ]);
}

function confirmStay(Booking $booking): void
{
    app(CapacityService::class)->reserve($booking, function (Booking $locked): void {
        $locked->status = BookingStatus::Confirmed;
        $locked->save();
    });
}

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');
    $this->listing = Listing::factory()->create(['capacity' => 3]);
    $this->capacity = app(CapacityService::class);
});

it('counts every pet of confirmed and running stays', function () {
    stay($this->listing, '10 10:00', '12 10:00', 2);
    stay($this->listing, '11 10:00', '13 10:00', 1, BookingStatus::InProgress);

    expect($this->capacity->peakOccupancy($this->listing, at('10 10:00'), at('13 10:00')))->toBe(3);
});

it('ignores the statuses that do not hold slots (RN-03, RN-12)', function (BookingStatus $status) {
    stay($this->listing, '10 10:00', '12 10:00', 3, $status);

    expect($this->capacity->peakOccupancy($this->listing, at('10 10:00'), at('12 10:00')))->toBe(0)
        ->and($this->capacity->isAvailable($this->listing, at('10 10:00'), at('12 10:00'), 3))->toBeTrue();
})->with([
    BookingStatus::Requested,
    BookingStatus::Accepted,
    BookingStatus::Completed,
    BookingStatus::Interrupted,
    BookingStatus::Declined,
    BookingStatus::Expired,
    BookingStatus::Cancelled,
]);

it('takes the highest simultaneous occupancy, not the sum of the stays', function () {
    stay($this->listing, '10 10:00', '11 10:00', 2);
    stay($this->listing, '11 10:00', '12 10:00', 2);

    expect($this->capacity->peakOccupancy($this->listing, at('10 00:00'), at('13 00:00')))->toBe(2)
        ->and($this->capacity->isAvailable($this->listing, at('10 00:00'), at('13 00:00'), 1))->toBeTrue()
        ->and($this->capacity->isAvailable($this->listing, at('10 00:00'), at('13 00:00'), 2))->toBeFalse();
});

it('treats a stay that starts when another ends as free', function () {
    stay($this->listing, '10 10:00', '12 10:00', 3);

    expect($this->capacity->isAvailable($this->listing, at('12 10:00'), at('13 10:00'), 3))->toBeTrue()
        ->and($this->capacity->isAvailable($this->listing, at('09 10:00'), at('10 10:00'), 3))->toBeTrue()
        ->and($this->capacity->isAvailable($this->listing, at('12 09:59'), at('13 10:00'), 1))->toBeFalse();
});

it('refuses blocked periods', function () {
    $this->listing->unavailablePeriods()->create(['starts_at' => at('10 00:00'), 'ends_at' => at('11 00:00')]);

    expect($this->capacity->isAvailable($this->listing, at('10 12:00'), at('12 00:00'), 1))->toBeFalse();
});

it('frees the slots as soon as a stay is cancelled or interrupted', function (BookingStatus $status) {
    $booking = stay($this->listing, '10 10:00', '12 10:00', 3);
    $booking->status = $status;
    $booking->save();

    expect($this->capacity->isAvailable($this->listing, at('10 10:00'), at('12 10:00'), 3))->toBeTrue();
})->with([BookingStatus::Cancelled, BookingStatus::Interrupted]);

it('frees a blocked period at the instant it ends', function () {
    $this->listing->unavailablePeriods()->create(['starts_at' => at('10 00:00'), 'ends_at' => at('11 00:00')]);

    expect($this->capacity->isAvailable($this->listing, at('11 00:00'), at('12 00:00'), 3))->toBeTrue()
        ->and($this->capacity->isAvailable($this->listing, at('10 23:59'), at('12 00:00'), 1))->toBeFalse();
});

it('does not count the stays of another listing', function () {
    stay(Listing::factory()->create(), '10 10:00', '12 10:00', 3);

    expect($this->capacity->peakOccupancy($this->listing, at('10 10:00'), at('12 10:00')))->toBe(0);
});

it('frees the slots at the moment of a cancellation or of an interruption (RN-03)', function (BookingStatus $status, string $action) {
    $booking = stay($this->listing, '10 10:00', '12 10:00', 3, $status);
    $booking->forceFill(['base_amount_cents' => 45000, 'price_cents' => 47250])->save();
    $this->travelTo($status === BookingStatus::InProgress ? at('11 10:00') : at('05 10:00'));

    expect($this->capacity->isAvailable($this->listing, at('11 12:00'), at('12 00:00'), 1))->toBeFalse();

    app(BookingCancellationService::class)->{$action}($booking, $booking->petOwner);

    expect($this->capacity->isAvailable($this->listing, at('11 12:00'), at('12 00:00'), 3))->toBeTrue();
})->with([
    'cancellation' => [BookingStatus::Confirmed, 'cancel'],
    'interruption' => [BookingStatus::InProgress, 'interruptByPetOwner'],
]);

it('confirms a booking while there is room', function () {
    stay($this->listing, '10 10:00', '12 10:00', 2);
    $booking = stay($this->listing, '10 10:00', '12 10:00', 1, BookingStatus::Accepted);

    confirmStay($booking);

    expect($booking->status)->toBe(BookingStatus::Confirmed);
});

it('refuses a booking without room and changes nothing (RN-12)', function () {
    stay($this->listing, '10 10:00', '12 10:00', 2);
    $booking = stay($this->listing, '11 10:00', '13 10:00', 2, BookingStatus::Accepted);

    expect(fn () => confirmStay($booking))->toThrow(NotEnoughSlotsException::class)
        ->and($booking->refresh()->status)->toBe(BookingStatus::Accepted);
});

it('undoes the confirmation when it fails half way', function () {
    $booking = stay($this->listing, '10 10:00', '12 10:00', 1, BookingStatus::Accepted);

    expect(fn () => $this->capacity->reserve($booking, function (Booking $locked): void {
        $locked->status = BookingStatus::Confirmed;
        $locked->save();

        throw new RuntimeException('payment failed');
    }))->toThrow(RuntimeException::class)
        ->and($booking->refresh()->status)->toBe(BookingStatus::Accepted);
});

it('does not reserve the same booking twice', function () {
    $booking = stay($this->listing, '10 10:00', '12 10:00', 1);

    expect(fn () => confirmStay($booking))->toThrow(LogicException::class);
});

it('finds the highest occupancy from an instant on (RN-23)', function () {
    stay($this->listing, '02 10:00', '03 10:00', 3, BookingStatus::Completed);
    stay($this->listing, '05 10:00', '07 10:00', 1, BookingStatus::InProgress);
    stay($this->listing, '06 10:00', '08 10:00', 1);
    stay($this->listing, '20 10:00', '21 10:00', 1);
    stay($this->listing, '06 10:00', '07 10:00', 3, BookingStatus::Requested);

    expect($this->capacity->highestOccupancyFrom($this->listing, at('01 09:00')))->toBe(2)
        ->and($this->capacity->highestOccupancyFrom($this->listing, at('07 10:00')))->toBe(1)
        ->and($this->capacity->highestOccupancyFrom($this->listing, at('21 10:00')))->toBe(0);
});

it('lists the listings without room for the pets', function () {
    stay($this->listing, '10 10:00', '12 10:00', 2);
    $free = Listing::factory()->create();

    $full = fn (int $pets) => $this->capacity->listingsWithoutRoom(at('10 12:00'), at('11 12:00'), $pets)->all();

    expect($full(1))->toBe([])
        ->and($full(2))->toBe([$this->listing->id])
        ->and($full(2))->not->toContain($free->id);
});

it('lists the nights blocked by the host or without a free slot, from noon to noon (RF-10, RN-03)', function () {
    $this->listing->unavailablePeriods()->create(['starts_at' => at('20 10:00'), 'ends_at' => at('22 18:00')]);
    // Full from the 10th at 10:00 to the 12th at 10:00; one slot left on the 12th.
    stay($this->listing, '10 10:00', '12 10:00', 3);
    stay($this->listing, '12 10:00', '13 10:00', 2);

    expect($this->capacity->unavailableNights($this->listing, 31))
        ->toBe(['2026-12-09', '2026-12-10', '2026-12-11', '2026-12-19', '2026-12-20', '2026-12-21', '2026-12-22']);
});

it('lists no night when nothing blocks the listing', function () {
    stay($this->listing, '10 10:00', '12 10:00', 1, BookingStatus::Requested);

    expect($this->capacity->unavailableNights($this->listing))->toBe([]);
});
