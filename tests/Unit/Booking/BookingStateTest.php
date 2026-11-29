<?php

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingLifecycleService;
use Carbon\CarbonImmutable;

/**
 * States of ERS section 3.1, transitions of section 3.2 and the moments in which each action
 * is possible (RN-13 to RN-15), with simulated time.
 *
 * The table is written from the ERS, on purpose without reading it from the enum.
 */
function ersTransitions(): array
{
    return [
        'requested' => ['accepted', 'declined', 'cancelled', 'expired'],
        'accepted' => ['confirmed', 'cancelled', 'expired'],
        'confirmed' => ['in_progress', 'cancelled'],
        'in_progress' => ['completed', 'interrupted'],
        'completed' => [],
        'interrupted' => [],
        'declined' => [],
        'expired' => [],
        'cancelled' => [],
    ];
}

/**
 * A booking from 10/12 10:00 to 13/12 10:00.
 */
function bookingIn(BookingStatus $status): Booking
{
    return Booking::factory()->status($status)->create([
        'starts_at' => CarbonImmutable::parse('2026-12-10 10:00'),
        'ends_at' => CarbonImmutable::parse('2026-12-13 10:00'),
    ]);
}

beforeEach(function () {
    $this->travelTo('2026-12-01 09:00:00');
    $this->lifecycle = app(BookingLifecycleService::class);
});

it('has exactly the states of the ERS', function () {
    expect(array_column(BookingStatus::cases(), 'value'))->toEqualCanonicalizing(array_keys(ersTransitions()));
});

it('allows exactly the transitions of ERS section 3.2', function (BookingStatus $from) {
    $allowed = array_values(array_filter(BookingStatus::cases(), fn (BookingStatus $to) => $from->canTransitionTo($to)));

    expect(array_column($allowed, 'value'))->toEqualCanonicalizing(ersTransitions()[$from->value]);
})->with(BookingStatus::cases());

it('records date, actor, previous state, new state and reason of a transition (RNF-12)', function () {
    $booking = bookingIn(BookingStatus::Requested);
    $actor = User::factory()->create();

    $this->lifecycle->transition($booking, BookingStatus::Accepted, $actor, 'Datas livres');
    $this->travel(2)->hours();
    $this->lifecycle->transition($booking, BookingStatus::Expired, null);

    [$first, $second] = $booking->events()->get()->all();

    expect($booking->refresh()->status)->toBe(BookingStatus::Expired)
        ->and([$first->from_status, $first->to_status, $first->actor_id, $first->reason])
        ->toBe([BookingStatus::Requested, BookingStatus::Accepted, $actor->id, 'Datas livres'])
        ->and($first->occurred_at->format('Y-m-d H:i'))->toBe('2026-12-01 09:00')
        // The system has no actor.
        ->and([$second->from_status, $second->to_status, $second->actor_id])
        ->toBe([BookingStatus::Accepted, BookingStatus::Expired, null])
        ->and($second->occurred_at->format('Y-m-d H:i'))->toBe('2026-12-01 11:00');
});

it('refuses every other transition and records nothing', function (BookingStatus $from) {
    $booking = bookingIn($from);

    foreach (BookingStatus::cases() as $target) {
        if (in_array($target->value, ersTransitions()[$from->value], true)) {
            continue;
        }

        expect(fn () => $this->lifecycle->transition($booking, $target, null))->toThrow(BusinessRuleException::class);
    }

    expect($booking->refresh()->status)->toBe($from)
        ->and($booking->events()->count())->toBe(0);
})->with(BookingStatus::cases());

it('holds slots only while confirmed or under way (RN-03)', function (BookingStatus $status) {
    expect($status->occupiesSlots())->toBe(in_array($status, [BookingStatus::Confirmed, BookingStatus::InProgress], true));
})->with(BookingStatus::cases());

it('lets each party give up only before payment (RF-16)', function (BookingStatus $status, bool $petOwner, bool $host) {
    $booking = bookingIn($status);

    expect($booking->canBeWithdrawnBy($booking->petOwner))->toBe($petOwner)
        ->and($booking->canBeWithdrawnBy($booking->host))->toBe($host);
})->with([
    'requested' => [BookingStatus::Requested, true, false],
    'accepted' => [BookingStatus::Accepted, true, true],
    'confirmed' => [BookingStatus::Confirmed, false, false],
    'in progress' => [BookingStatus::InProgress, false, false],
    'cancelled' => [BookingStatus::Cancelled, false, false],
]);

it('cancels a confirmed booking only before the check in (RN-13)', function (string $moment, bool $possible) {
    $booking = bookingIn(BookingStatus::Confirmed);

    $this->travelTo($moment);

    expect($booking->canBeCancelled())->toBe($possible);
})->with([
    'one second before' => ['2026-12-10 09:59:59', true],
    'at the check in' => ['2026-12-10 10:00:00', false],
    'after it' => ['2026-12-10 10:00:01', false],
]);

it('interrupts a stay only before its end (RN-14, RN-15)', function (string $moment, bool $possible) {
    $booking = bookingIn(BookingStatus::InProgress);

    $this->travelTo($moment);

    expect($booking->canBeInterrupted())->toBe($possible);
})->with([
    'one second before the end' => ['2026-12-13 09:59:59', true],
    'at the end' => ['2026-12-13 10:00:00', false],
    'after it' => ['2026-12-14 10:00:00', false],
]);

it('lets an unanswered interruption request lapse at the end of the stay (RN-15)', function () {
    $booking = bookingIn(BookingStatus::InProgress);
    $booking->forceFill(['interruption_requested_at' => '2026-12-11 10:00:00'])->save();

    $this->travelTo('2026-12-13 09:59:59');
    expect($booking->hasPendingInterruption())->toBeTrue();

    $this->travelTo('2026-12-13 10:00:00');
    expect($booking->hasPendingInterruption())->toBeFalse()
        ->and($booking->status)->toBe(BookingStatus::InProgress);
});
