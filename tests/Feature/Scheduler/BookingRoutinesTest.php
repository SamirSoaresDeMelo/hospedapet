<?php

use App\Enums\BookingStatus;
use App\Models\Booking;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
});

function scheduledBooking(BookingStatus $status, array $attributes = []): Booking
{
    return Booking::factory()->status($status)->withPets()->create([
        'starts_at' => '2026-12-10 10:00',
        'ends_at' => '2026-12-13 10:00',
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
        'service_fee_percent' => 5,
        ...$attributes,
    ]);
}

it('expires a request not answered within 48 hours, or at the check in (RN-11)', function (array $attributes, string $now, BookingStatus $expected) {
    $booking = scheduledBooking(BookingStatus::Requested, $attributes);
    $this->travelTo($now);

    $this->artisan('bookings:expire-requests')->assertSuccessful();

    expect($booking->refresh()->status)->toBe($expected);
})->with([
    'deadline reached' => [['response_due_at' => '2026-12-03 09:00'], '2026-12-03 09:00', BookingStatus::Expired],
    'one minute before the deadline' => [['response_due_at' => '2026-12-03 09:00'], '2026-12-03 08:59', BookingStatus::Requested],
    'check in before the deadline' => [['starts_at' => '2026-12-02 08:00', 'ends_at' => '2026-12-03 08:00', 'response_due_at' => '2026-12-03 09:00'], '2026-12-02 08:00', BookingStatus::Expired],
]);

it('expires an accepted booking not paid within 24 hours, or at the check in (RN-12)', function (array $attributes, string $now, BookingStatus $expected) {
    $booking = scheduledBooking(BookingStatus::Accepted, $attributes);
    $this->travelTo($now);

    $this->artisan('bookings:expire-unpaid')->assertSuccessful();

    expect($booking->refresh()->status)->toBe($expected);
})->with([
    'deadline reached' => [['payment_due_at' => '2026-12-02 09:00'], '2026-12-02 09:00', BookingStatus::Expired],
    'one minute before the deadline' => [['payment_due_at' => '2026-12-02 09:00'], '2026-12-02 08:59', BookingStatus::Accepted],
    'check in before the deadline' => [['starts_at' => '2026-12-01 20:00', 'ends_at' => '2026-12-02 20:00', 'payment_due_at' => '2026-12-02 09:00'], '2026-12-01 20:00', BookingStatus::Expired],
]);

it('records the expiration as done by the system (RNF-12)', function () {
    $booking = scheduledBooking(BookingStatus::Requested, ['response_due_at' => '2026-12-03 09:00']);
    $this->travelTo('2026-12-03 09:00');

    $this->artisan('bookings:expire-requests');

    $event = $booking->events()->latest('id')->first();
    expect($event->actor_id)->toBeNull()
        ->and($event->from_status)->toBe(BookingStatus::Requested)
        ->and($event->to_status)->toBe(BookingStatus::Expired)
        ->and($event->reason)->toBe(__('bookings.history_notes.response_expired'))
        ->and($event->occurred_at->format('Y-m-d H:i'))->toBe('2026-12-03 09:00');
});

it('starts and completes a stay at its dates (RN-17)', function () {
    $booking = scheduledBooking(BookingStatus::Confirmed);

    $this->travelTo('2026-12-10 09:59');
    $this->artisan('bookings:start-stays');
    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed);

    $this->travelTo('2026-12-10 10:00');
    $this->artisan('bookings:start-stays');
    expect($booking->refresh()->status)->toBe(BookingStatus::InProgress);

    $this->travelTo('2026-12-13 09:59');
    $this->artisan('bookings:complete-stays');
    expect($booking->refresh()->status)->toBe(BookingStatus::InProgress);

    $this->travelTo('2026-12-13 10:00');
    $this->artisan('bookings:complete-stays');
    expect($booking->refresh()->status)->toBe(BookingStatus::Completed);
});

it('records the shares of a full stay when it ends (RN-19)', function () {
    $booking = scheduledBooking(BookingStatus::InProgress, ['interruption_requested_at' => '2026-12-11 10:00', 'interruption_reason' => 'Viagem']);
    $this->travelTo('2026-12-13 10:00');

    $this->artisan('bookings:complete-stays');

    $booking->refresh();
    expect([$booking->refund_cents, $booking->payout_cents, $booking->fee_cents])->toBe([0, 45000, 2250])
        // RN-15: an unanswered interruption request lapses with the end of the stay.
        ->and($booking->interruption_requested_at)->toBeNull();
});

it('changes nothing more when a routine runs again (RNF-07)', function () {
    $booking = scheduledBooking(BookingStatus::Requested, ['response_due_at' => '2026-12-03 09:00']);
    $this->travelTo('2026-12-03 09:05');

    $this->artisan('bookings:expire-requests')->expectsOutput('1 request(s) expired.');
    $this->artisan('bookings:expire-requests')->expectsOutput('0 request(s) expired.');

    expect($booking->events()->count())->toBe(1);
});

it('leaves bookings of other statuses alone', function (string $command, BookingStatus $status) {
    $booking = scheduledBooking($status, ['response_due_at' => '2026-12-01 08:00', 'payment_due_at' => '2026-12-01 08:00']);
    $this->travelTo('2026-12-20 10:00');

    $this->artisan($command);

    expect($booking->refresh()->status)->toBe($status);
})->with([
    'expire requests vs accepted' => ['bookings:expire-requests', BookingStatus::Accepted],
    'expire unpaid vs requested' => ['bookings:expire-unpaid', BookingStatus::Requested],
    'start vs cancelled' => ['bookings:start-stays', BookingStatus::Cancelled],
    'complete vs interrupted' => ['bookings:complete-stays', BookingStatus::Interrupted],
]);

it('schedules every routine each minute (RF-29)', function () {
    $this->artisan('schedule:list')
        ->expectsOutputToContain('bookings:expire-requests')
        ->expectsOutputToContain('bookings:expire-unpaid')
        ->expectsOutputToContain('bookings:start-stays')
        ->expectsOutputToContain('bookings:complete-stays');
});
